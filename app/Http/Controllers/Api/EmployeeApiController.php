<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PayrollController;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ShiftAssignment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EmployeeApiController extends Controller
{
    /**
     * Resolve the authenticated employee record.
     */
    private function resolveEmployee(Request $request, array $relations = []): Employee
    {
        $query = Employee::query();

        if (! empty($relations)) {
            $query->with($relations);
        }

        return $query
            ->where('user_id', $request->user()->user_id)
            ->firstOrFail();
    }

    /**
     * Get today's shift assignment for a published schedule.
     */
    private function getTodayPublishedAssignment(int $employeeId, string $dateString): ?ShiftAssignment
    {
        return ShiftAssignment::with(['shift.schedule'])
            ->where('employee_id', $employeeId)
            ->whereHas('shift', function ($query) use ($dateString) {
                $query->whereDate('shift_date', $dateString)
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            })
            ->first();
    }

    /**
     * Calculate worked seconds for a single attendance record up to $referenceTime.
     */
    private function calculateWorkedSeconds(Attendance $attendance, Carbon $referenceTime): int
    {
        if (! $attendance->clock_in) {
            return 0;
        }

        $clockIn = Carbon::parse($attendance->clock_in);
        $clockOut = $attendance->clock_out
            ? Carbon::parse($attendance->clock_out)
            : $referenceTime->copy();

        if ($clockOut->gt($referenceTime)) {
            $clockOut = $referenceTime->copy();
        }

        $completedBreakSeconds = (int) $attendance->break_seconds;

        if ($completedBreakSeconds === 0 && (int) $attendance->break_minutes > 0) {
            $completedBreakSeconds = (int) $attendance->break_minutes * 60;
        }

        $workedSeconds = max(
            0,
            $clockOut->timestamp - $clockIn->timestamp - $completedBreakSeconds
        );

        if ($attendance->break_started_at && ! $attendance->clock_out) {
            $activeBreakSeconds = max(
                0,
                $referenceTime->timestamp - Carbon::parse($attendance->break_started_at)->timestamp
            );

            $workedSeconds = max(0, $workedSeconds - $activeBreakSeconds);
        }

        return $workedSeconds;
    }

    /**
     * Employee dashboard summary data.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request, ['user', 'department']);
        $now = now();
        $today = $now->toDateString();

        // Annual leave balance
        $annualLeaveAllowance = (float) $employee->annual_leave_allowance;
        $yearStart = $now->copy()->startOfYear();
        $yearEnd = $now->copy()->endOfYear();

        $approvedAnnualLeaveRequests = $employee->leaveRequests()
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->whereRaw('LOWER(leave_type) = ?', ['annual leave'])
            ->whereDate('start_date', '<=', $yearEnd->toDateString())
            ->whereDate('end_date', '>=', $yearStart->toDateString())
            ->get();

        $annualLeaveUsed = 0;

        foreach ($approvedAnnualLeaveRequests as $leaveRequest) {
            $startDate = Carbon::parse($leaveRequest->start_date);
            $endDate = Carbon::parse($leaveRequest->end_date);

            if ($startDate->lt($yearStart)) {
                $startDate = $yearStart->copy();
            }

            if ($endDate->gt($yearEnd)) {
                $endDate = $yearEnd->copy();
            }

            $annualLeaveUsed += $startDate->diffInDays($endDate) + 1;
        }

        $remainingAnnualLeave = max(0, $annualLeaveAllowance - $annualLeaveUsed);

        // Today's shift and attendance
        $todayAssignment = $this->getTodayPublishedAssignment($employee->employee_id, $today);
        $todayAttendance = null;

        if ($todayAssignment) {
            $todayAttendance = Attendance::where('assignment_id', $todayAssignment->assignment_id)
                ->where('employee_id', $employee->employee_id)
                ->first();
        }

        $shiftStatus = 'No shift assigned';
        $shiftHeading = 'Enjoy your day.';
        $shiftDetails = 'You do not have a published shift scheduled for today.';
        $clockedInTime = null;

        if ($todayAssignment && $todayAssignment->shift) {
            $shift = $todayAssignment->shift;
            $shiftStart = Carbon::parse($shift->start_time)->format('h:i A');
            $shiftEnd = Carbon::parse($shift->end_time)->format('h:i A');

            $shiftStatus = 'Not clocked in';
            $shiftHeading = 'Your shift is scheduled.';
            $shiftDetails = $shiftStart . ' – ' . $shiftEnd;

            if ($todayAttendance && $todayAttendance->clock_in) {
                $clockedInTime = Carbon::parse($todayAttendance->clock_in)->format('h:i A');

                if ($todayAttendance->clock_out) {
                    $shiftStatus = 'Shift completed';
                    $shiftHeading = 'You have finished your shift.';
                } elseif ($todayAttendance->break_started_at) {
                    $shiftStatus = 'On break';
                    $shiftHeading = 'Enjoy your break.';
                } else {
                    $shiftStatus = 'On the clock';
                    $shiftHeading = 'Make today count.';
                }
            }
        }

        $todayWorkedSeconds = $todayAttendance
            ? $this->calculateWorkedSeconds($todayAttendance, $now)
            : 0;

        $isOnBreak = (bool) (
            $todayAttendance
            && $todayAttendance->break_started_at
            && ! $todayAttendance->clock_out
        );

        $scheduledBreakMinutes = (int) ($todayAssignment?->shift?->break_minutes ?? 0);

        // Weekly hours worked
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);

        $weeklyAttendances = Attendance::where('employee_id', $employee->employee_id)
            ->whereBetween('clock_in', [$weekStart, $weekEnd])
            ->get();

        $weeklyWorkedSeconds = 0;

        foreach ($weeklyAttendances as $attendance) {
            $weeklyWorkedSeconds += $this->calculateWorkedSeconds($attendance, $now);
        }

        $weeklyWorkedHours = round($weeklyWorkedSeconds / 3600, 2);

        // Scheduled hours this week
        $weeklyAssignments = ShiftAssignment::with('shift')
            ->where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) use ($weekStart, $weekEnd) {
                $query->whereBetween('shift_date', [
                    $weekStart->toDateString(),
                    $weekEnd->toDateString(),
                ])
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            })
            ->get();

        $scheduledSeconds = 0;

        foreach ($weeklyAssignments as $assignment) {
            $shift = $assignment->shift;

            if (! $shift) {
                continue;
            }

            $shiftDate = Carbon::parse($shift->shift_date)->toDateString();
            $scheduledStart = Carbon::parse($shiftDate . ' ' . $shift->start_time);
            $scheduledEnd = Carbon::parse($shiftDate . ' ' . $shift->end_time);

            if ($scheduledEnd->lte($scheduledStart)) {
                $scheduledEnd->addDay();
            }

            $scheduledSeconds += max(
                0,
                $scheduledEnd->timestamp
                    - $scheduledStart->timestamp
                    - ((int) $shift->break_minutes * 60)
            );
        }

        $scheduledHours = round($scheduledSeconds / 3600, 2);

        // Upcoming approved leave
        $upcomingLeave = $employee->leaveRequests()
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->first();

        $upcomingLeaveDays = null;

        if ($upcomingLeave) {
            $upcomingLeaveDays = Carbon::parse($upcomingLeave->start_date)
                ->diffInDays(Carbon::parse($upcomingLeave->end_date)) + 1;
        }

        return response()->json([
            'employee' => $employee,
            'leave' => [
                'annual_allowance' => $annualLeaveAllowance,
                'annual_used' => $annualLeaveUsed,
                'remaining_annual_leave' => $remainingAnnualLeave,
                'upcoming_approved_leave' => $upcomingLeave,
                'upcoming_leave_days' => $upcomingLeaveDays,
            ],
            'shift_status' => [
                'status' => $shiftStatus,
                'heading' => $shiftHeading,
                'details' => $shiftDetails,
                'clocked_in_time' => $clockedInTime,
                'is_on_break' => $isOnBreak,
                'scheduled_break_minutes' => $scheduledBreakMinutes,
                'assignment' => $todayAssignment,
                'attendance' => $todayAttendance,
            ],
            'time' => [
                'today_worked_seconds' => $todayWorkedSeconds,
                'weekly_worked_seconds' => $weeklyWorkedSeconds,
                'weekly_worked_hours' => $weeklyWorkedHours,
                'scheduled_hours' => $scheduledHours,
            ],
            'meta' => [
                'current_day' => $now->format('l'),
                'timestamp' => $now->toIso8601String(),
            ],
        ]);
    }

    /**
     * Get the authenticated employee's profile.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        $employee = Employee::with('user')
            ->where('user_id', $user->user_id)
            ->firstOrFail();

        return response()->json([
            'employee' => $employee,
        ]);
    }

    /**
     * Update the authenticated employee's user profile using only provided fields.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => 'sometimes|required|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',
            'phone_number' => 'sometimes|nullable|string|max:20',
            'location' => 'sometimes|nullable|string|max:255',
            'profile_picture' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'current_password' => 'required_with:password|string',
            'password' => 'sometimes|nullable|string|min:8|confirmed',
        ]);

        if (
            !empty($validated['password'])
            && !Hash::check($validated['current_password'] ?? '', $user->password)
        ) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $updateData = [];

        foreach (['first_name', 'last_name', 'phone_number', 'location'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        if (array_key_exists('first_name', $validated) || array_key_exists('last_name', $validated)) {
            $firstName = $validated['first_name'] ?? $user->first_name;
            $lastName = $validated['last_name'] ?? $user->last_name;
            $updateData['name'] = trim($firstName . ' ' . $lastName);
        }

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $oldPicture = $user->profile_picture;
        $hasNewPicture = $request->hasFile('profile_picture');
        $removePicture = array_key_exists('profile_picture', $validated)
            && $validated['profile_picture'] === null;

        if ($hasNewPicture) {
            $updateData['profile_picture'] = $request->file('profile_picture')
                ->store('profile-pictures', 'public');
        } elseif ($removePicture) {
            $updateData['profile_picture'] = null;
        }

        if (!empty($updateData)) {
            DB::transaction(function () use ($user, $updateData) {
                $user->update($updateData);
            });
        }

        if (($hasNewPicture || $removePicture) && $oldPicture) {
            Storage::disk('public')->delete($oldPicture);
        }

        $employee = $this->resolveEmployee($request, ['user', 'department']);

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user->fresh(),
            'employee' => $employee,
        ]);
    }

        /**
     * Get today's time entry status, shift assignment, and attendance record.
     */
    public function timeEntry(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);
        $now = now();

        $assignment = $this->getTodayPublishedAssignment(
            $employee->employee_id,
            $now->toDateString()
        );

        $attendance = null;

        if ($assignment) {
            $attendance = Attendance::where('assignment_id', $assignment->assignment_id)
                ->where('employee_id', $employee->employee_id)
                ->first();
        }

        return response()->json([
            'employee_id' => $employee->employee_id,
            'assignment' => $assignment,
            'attendance' => $attendance,
            'scheduled_break_minutes' => (int) ($assignment?->shift?->break_minutes ?? 0),
            'worked_seconds_today' => $attendance
                ? $this->calculateWorkedSeconds($attendance, $now)
                : 0,
            'is_on_break' => (bool) ($attendance && $attendance->break_started_at && ! $attendance->clock_out),
        ]);
    }

    /**
     * Clock in for today's published shift assignment.
     */
    public function clockIn(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $assignment = $this->getTodayPublishedAssignment(
            $employee->employee_id,
            now()->toDateString()
        );

        if (! $assignment) {
            return response()->json([
                'message' => 'You do not have a published shift assigned for today.',
            ], 404);
        }

        $existingAttendance = Attendance::where('assignment_id', $assignment->assignment_id)
            ->where('employee_id', $employee->employee_id)
            ->first();

        if ($existingAttendance) {
            return response()->json([
                'message' => 'Attendance has already been recorded for this shift.',
                'attendance' => $existingAttendance,
            ], 409);
        }

        $attendance = Attendance::create([
            'employee_id' => $employee->employee_id,
            'assignment_id' => $assignment->assignment_id,
            'clock_in' => now(),
            'clock_out' => null,
            'break_minutes' => 0,
            'break_seconds' => 0,
            'break_started_at' => null,
        ]);

        return response()->json([
            'message' => 'You have successfully clocked in.',
            'attendance' => $attendance,
        ], 201);
    }

    /**
     * Start a break during an active clock-in session.
     */
    public function startBreak(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $attendance = Attendance::where('employee_id', $employee->employee_id)
            ->whereDate('clock_in', now()->toDateString())
            ->whereNull('clock_out')
            ->first();

        if (! $attendance) {
            return response()->json([
                'message' => 'You must be clocked in before starting a break.',
            ], 422);
        }

        if ($attendance->break_started_at) {
            return response()->json([
                'message' => 'You are already on a break.',
                'attendance' => $attendance,
            ], 409);
        }

        $attendance->update([
            'break_started_at' => now(),
        ]);

        return response()->json([
            'message' => 'Your break has started.',
            'attendance' => $attendance->fresh(),
        ]);
    }

    /**
     * End the active break and accumulate break duration.
     */
    public function endBreak(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $attendance = Attendance::where('employee_id', $employee->employee_id)
            ->whereDate('clock_in', now()->toDateString())
            ->whereNull('clock_out')
            ->first();

        if (! $attendance) {
            return response()->json([
                'message' => 'No active attendance record was found.',
            ], 404);
        }

        if (! $attendance->break_started_at) {
            return response()->json([
                'message' => 'You are not currently on a break.',
            ], 422);
        }

        $breakStart = Carbon::parse($attendance->break_started_at);
        $breakSeconds = max(0, now()->timestamp - $breakStart->timestamp);
        $totalBreakSeconds = (int) $attendance->break_seconds + $breakSeconds;

        $attendance->update([
            'break_seconds' => $totalBreakSeconds,
            'break_minutes' => intdiv($totalBreakSeconds, 60),
            'break_started_at' => null,
        ]);

        return response()->json([
            'message' => 'Your break has ended. Your timer has resumed.',
            'break_duration_seconds' => $breakSeconds,
            'attendance' => $attendance->fresh(),
        ]);
    }

    /**
     * Alias for ending a break / resuming work.
     */
    public function resumeWork(Request $request): JsonResponse
    {
        return $this->endBreak($request);
    }

    /**
     * Clock out of today's published shift.
     */
    public function clockOut(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $assignment = $this->getTodayPublishedAssignment(
            $employee->employee_id,
            now()->toDateString()
        );

        if (! $assignment) {
            return response()->json([
                'message' => 'You do not have a published shift assigned for today.',
            ], 404);
        }

        $attendance = Attendance::where('assignment_id', $assignment->assignment_id)
            ->where('employee_id', $employee->employee_id)
            ->first();

        if (! $attendance) {
            return response()->json([
                'message' => 'You must clock in before you can clock out.',
            ], 422);
        }

        if ($attendance->clock_out) {
            return response()->json([
                'message' => 'You have already clocked out for this shift.',
                'attendance' => $attendance,
            ], 409);
        }

        if ($attendance->break_started_at) {
            return response()->json([
                'message' => 'Please end your break before clocking out.',
            ], 422);
        }

        $attendance->update([
            'clock_out' => now(),
        ]);

        return response()->json([
            'message' => 'You have successfully clocked out.',
            'attendance' => $attendance->fresh(),
        ]);
    }

    /**
     * List the authenticated employee's leave requests.
     */
    public function leaveRequests(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $requests = LeaveRequest::where('employee_id', $employee->employee_id)
            ->orderByDesc('start_date')
            ->get();

        return response()->json([
            'leave_requests' => $requests,
        ]);
    }

    /**
     * List the authenticated employee's published shift assignments.
     */
    public function mySchedule(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $assignments = ShiftAssignment::with(['shift.schedule'])
            ->where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) {
                $query->whereHas('schedule', function ($scheduleQuery) {
                    $scheduleQuery->where('status', 'Published');
                });
            })
            ->get();

        return response()->json([
            'assignments' => $assignments,
        ]);
    }

    /**
     * List the authenticated employee's processed payslips.
     */
    public function payslips(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        $payrolls = app(PayrollController::class)
            ->employeePayslips($employee->employee_id);

        return response()->json([
            'employee_id' => $employee->employee_id,
            'payrolls' => $payrolls,
        ]);
    }
}
