<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\User;
use App\Models\Department;
use App\Models\ShiftAssignment;
use App\Models\Attendance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\PayrollController;
use Carbon\Carbon;

class EmployeeController extends Controller
{
    public function dashboard()
    {
        $employee = Employee::with(['user', 'department'])
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $now = now();

        /*
         * Annual leave balance
         */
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

        $remainingAnnualLeave = max(
            0,
            $annualLeaveAllowance - $annualLeaveUsed
        );

        /*
         * Today's shift and attendance
         */
        $today = $now->toDateString();

        $todayAssignment = ShiftAssignment::with(['shift.schedule'])
            ->where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) use ($today) {
                $query->whereDate('shift_date', $today)
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            })
            ->first();

        $todayAttendance = null;

        if ($todayAssignment) {
            $todayAttendance = Attendance::where(
                'assignment_id',
                $todayAssignment->assignment_id
            )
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
                $clockedInTime = Carbon::parse(
                    $todayAttendance->clock_in
                )->format('h:i A');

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

        /*
         * Time worked today
         */
        $todayWorkedSeconds = 0;

        if ($todayAttendance && $todayAttendance->clock_in) {
            $clockIn = Carbon::parse($todayAttendance->clock_in);

            $clockOut = $todayAttendance->clock_out
                ? Carbon::parse($todayAttendance->clock_out)
                : $now->copy();

            if ($clockOut->gt($now)) {
                $clockOut = $now->copy();
            }

            $completedBreakSeconds = (int) $todayAttendance->break_seconds;

            // Fallback for older records that have not been converted.
            if (
                $completedBreakSeconds === 0
                && (int) $todayAttendance->break_minutes > 0
            ) {
                $completedBreakSeconds =
                    (int) $todayAttendance->break_minutes * 60;
            }

            $todayWorkedSeconds = max(
                0,
                $clockOut->timestamp
                    - $clockIn->timestamp
                    - $completedBreakSeconds
            );

            // Do not count time elapsed during an active break.
            if ($todayAttendance->break_started_at) {
                $activeBreakSeconds = max(
                    0,
                    $now->timestamp
                        - Carbon::parse($todayAttendance->break_started_at)->timestamp
                );

                $todayWorkedSeconds = max(
                    0,
                    $todayWorkedSeconds - $activeBreakSeconds
                );
            }
        }

        $isOnBreak = $todayAttendance
            && $todayAttendance->break_started_at
            && !$todayAttendance->clock_out;

        $scheduledBreakMinutes = (int) (
            $todayAssignment?->shift?->break_minutes ?? 0
        );

        /*
         * Current week's date range
         */
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);

        /*
         * Weekly hours worked
         */
        $weeklyAttendances = Attendance::where(
            'employee_id',
            $employee->employee_id
        )
            ->whereBetween('clock_in', [$weekStart, $weekEnd])
            ->get();

        $weeklyWorkedSeconds = 0;

        foreach ($weeklyAttendances as $attendance) {
            if (!$attendance->clock_in) {
                continue;
            }

            $clockIn = Carbon::parse($attendance->clock_in);

            $clockOut = $attendance->clock_out
                ? Carbon::parse($attendance->clock_out)
                : $now->copy();

            if ($clockOut->gt($now)) {
                $clockOut = $now->copy();
            }

            $completedBreakSeconds = (int) $attendance->break_seconds;

            // Fallback for older records that have not been converted.
            if (
                $completedBreakSeconds === 0
                && (int) $attendance->break_minutes > 0
            ) {
                $completedBreakSeconds =
                    (int) $attendance->break_minutes * 60;
            }

            $workedSeconds = max(
                0,
                $clockOut->timestamp
                    - $clockIn->timestamp
                    - $completedBreakSeconds
            );

            // Exclude an ongoing break from weekly worked time too.
            if ($attendance->break_started_at) {
                $activeBreakSeconds = max(
                    0,
                    $now->timestamp
                        - Carbon::parse($attendance->break_started_at)->timestamp
                );

                $workedSeconds = max(
                    0,
                    $workedSeconds - $activeBreakSeconds
                );
            }

            $weeklyWorkedSeconds += $workedSeconds;
        }

        $weeklyWorkedHours = $weeklyWorkedSeconds / 3600;

        /*
         * Scheduled hours this week
         */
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

            if (!$shift) {
                continue;
            }

            $shiftDate = Carbon::parse($shift->shift_date)->toDateString();

            $scheduledStart = Carbon::parse(
                $shiftDate . ' ' . $shift->start_time
            );

            $scheduledEnd = Carbon::parse(
                $shiftDate . ' ' . $shift->end_time
            );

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

        $scheduledHours = $scheduledSeconds / 3600;

        /*
         * Upcoming approved leave
         */
        $upcomingLeave = $employee->leaveRequests()
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->first();

        $upcomingLeaveDays = null;

        if ($upcomingLeave) {
            $leaveStart = Carbon::parse($upcomingLeave->start_date);
            $leaveEnd = Carbon::parse($upcomingLeave->end_date);

            $upcomingLeaveDays = $leaveStart->diffInDays($leaveEnd) + 1;
        }

        /*
         * Footer message
         */
        $currentDay = $now->format('l');

        return view('employee.dashboard', compact(
            'employee',
            'annualLeaveAllowance',
            'annualLeaveUsed',
            'remainingAnnualLeave',
            'todayAssignment',
            'todayAttendance',
            'shiftStatus',
            'shiftHeading',
            'shiftDetails',
            'clockedInTime',
            'todayWorkedSeconds',
            'weeklyWorkedHours',
            'scheduledHours',
            'upcomingLeave',
            'upcomingLeaveDays',
            'currentDay',
            'isOnBreak',
            'scheduledBreakMinutes'
        ));
    }

    public function profile()
    {
        $employee = Employee::with(['user', 'department'])
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('employee.profile', compact('employee'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validatedData = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'phone_number' => 'nullable|string|max:20',
            'location' => 'nullable|string|max:255',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'remove_profile_picture' => 'nullable|boolean',
        ]);

        $updateData = [
            'first_name' => $validatedData['first_name'],
            'last_name' => $validatedData['last_name'],
            'phone_number' => $validatedData['phone_number'] ?? null,
            'location' => $validatedData['location'] ?? null,
        ];

        $oldProfilePicture = $user->profile_picture;

        if ($request->hasFile('profile_picture')) {
            $newPicturePath = $request->file('profile_picture')
                ->store('profile-pictures', 'public');

            $updateData['profile_picture'] = $newPicturePath;
        } elseif ($request->boolean('remove_profile_picture')) {
            $updateData['profile_picture'] = null;
        }

        DB::table('users')
            ->where('user_id', $user->user_id)
            ->update($updateData);

        if (
            ($request->hasFile('profile_picture') || $request->boolean('remove_profile_picture'))
            && $oldProfilePicture
        ) {
            Storage::disk('public')->delete($oldProfilePicture);
        }

        return redirect('/employee/profile')
            ->with('success', 'Profile updated successfully.');
    }

    public function removeProfilePicture()
    {
        $user = Auth::user();

        if (!$user->profile_picture) {
            return redirect('/employee/profile')
                ->with('error', 'You do not currently have a profile picture.');
        }

        $oldProfilePicture = $user->profile_picture;

        $user->update([
            'profile_picture' => null,
        ]);

        Storage::disk('public')->delete($oldProfilePicture);

        return redirect('/employee/profile')
            ->with('success', 'Profile picture removed successfully.');
    }

    public function updatePassword(Request $request)
    {
        $validatedData = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
            ],
        ]);

        $user = Auth::user();

        // The User model's hashed cast securely hashes this new password.
        $user->update([
            'password' => $validatedData['password'],
        ]);

        return redirect('/employee/profile')
            ->with('success', 'Password updated successfully.');
    }

        public function timeEntry()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $assignment = ShiftAssignment::with(['shift.schedule'])
            ->where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) {
                $query->whereDate('shift_date', now()->toDateString())
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            })
            ->first();

        $attendance = null;

        if ($assignment) {
            $attendance = Attendance::where(
                'assignment_id',
                $assignment->assignment_id
            )
                ->where('employee_id', $employee->employee_id)
                ->first();
        }

        $scheduledBreakMinutes = (int) (
            $assignment?->shift?->break_minutes ?? 0
        );

        return view('employee.time-entry', compact(
            'employee',
            'assignment',
            'attendance',
            'scheduledBreakMinutes'
        ));
    }

    public function clockIn()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $assignment = ShiftAssignment::where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) {
                $query->whereDate('shift_date', now()->toDateString())
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            })
            ->first();

        if (!$assignment) {
            return redirect('/employee/time-entry')
                ->with('error', 'You do not have a published shift assigned for today.');
        }

        $existingAttendance = Attendance::where(
            'assignment_id',
            $assignment->assignment_id
        )
            ->where('employee_id', $employee->employee_id)
            ->first();

        if ($existingAttendance) {
            return redirect('/employee/time-entry')
                ->with('error', 'Attendance has already been recorded for this shift.');
        }

        Attendance::create([
            'employee_id' => $employee->employee_id,
            'assignment_id' => $assignment->assignment_id,
            'clock_in' => now(),
            'clock_out' => null,
            'break_minutes' => 0,
            'break_seconds' => 0,
            'break_started_at' => null,
        ]);

        return redirect('/employee/time-entry')
            ->with('success', 'You have successfully clocked in.');
    }

    public function startBreak()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $attendance = Attendance::where('employee_id', $employee->employee_id)
            ->whereDate('clock_in', now()->toDateString())
            ->whereNull('clock_out')
            ->first();

        if (!$attendance) {
            return redirect('/employee/time-entry')
                ->with('error', 'You must be clocked in before starting a break.');
        }

        if ($attendance->break_started_at) {
            return redirect('/employee/time-entry')
                ->with('error', 'You are already on a break.');
        }

        $attendance->update([
            'break_started_at' => now(),
        ]);

        return redirect()->back()
            ->with('success', 'Your break has started.');
    }

    public function endBreak()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $attendance = Attendance::where('employee_id', $employee->employee_id)
            ->whereDate('clock_in', now()->toDateString())
            ->whereNull('clock_out')
            ->first();

        if (!$attendance) {
            return redirect('/employee/time-entry')
                ->with('error', 'No active attendance record was found.');
        }

        if (!$attendance->break_started_at) {
            return redirect()->back()
                ->with('error', 'You are not currently on a break.');
        }

        $breakStart = Carbon::parse($attendance->break_started_at);

        // Calculate the exact break duration in seconds.
        $breakSeconds = max(
            0,
            now()->timestamp - $breakStart->timestamp
        );

        // Accumulate this break with all previous breaks.
        $totalBreakSeconds = (int) $attendance->break_seconds
            + $breakSeconds;

        // Keep break_minutes synchronized for existing code.
        $totalBreakMinutes = intdiv($totalBreakSeconds, 60);

        $attendance->update([
            'break_seconds' => $totalBreakSeconds,
            'break_minutes' => $totalBreakMinutes,
            'break_started_at' => null,
        ]);

        return redirect()->back()
            ->with('success', 'Your break has ended. Your timer has resumed.');
    }

    public function clockOut()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $assignment = ShiftAssignment::where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) {
                $query->whereDate('shift_date', now()->toDateString())
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            })
            ->first();

        if (!$assignment) {
            return redirect('/employee/time-entry')
                ->with('error', 'You do not have a published shift assigned for today.');
        }

        $attendance = Attendance::where(
            'assignment_id',
            $assignment->assignment_id
        )
            ->where('employee_id', $employee->employee_id)
            ->first();

        if (!$attendance) {
            return redirect('/employee/time-entry')
                ->with('error', 'You must clock in before you can clock out.');
        }

        if ($attendance->clock_out) {
            return redirect('/employee/time-entry')
                ->with('error', 'You have already clocked out for this shift.');
        }

        if ($attendance->break_started_at) {
            return redirect('/employee/time-entry')
                ->with('error', 'Please end your break before clocking out.');
        }

        $attendance->update([
            'clock_out' => now(),
        ]);

        return redirect('/employee/time-entry')
            ->with('success', 'You have successfully clocked out.');
    }

    public function leaveRequests()
    {
        return view('employee.leave-requests');
    }

    public function mySchedule()
    {
        $employee = Employee::with('user')
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $today = now()->toDateString();

        /*
         * Load only this employee's assignments that belong to published
         * schedules. The existing ShiftAssignment relationships are used
         * to reach the related shift and its schedule.
         */
        $assignments = ShiftAssignment::with(['shift.schedule'])
            ->where('employee_id', $employee->employee_id)
            ->whereHas('shift', function ($query) {
                $query->whereHas('schedule', function ($scheduleQuery) {
                    $scheduleQuery->where('status', 'Published');
                });
            })
            ->get()
            ->filter(function ($assignment) {
                return $assignment->shift !== null;
            })
            ->sortBy(function ($assignment) {
                return Carbon::parse($assignment->shift->shift_date)->toDateString()
                    . ' '
                    . $assignment->shift->start_time;
            })
            ->values();

        /*
         * Convert the assigned shifts into a date-keyed structure that the
         * calendar can use directly.
         */
        $scheduleData = [];
        $scheduleShifts = collect();

        foreach ($assignments as $assignment) {
            $shift = $assignment->shift;
            $shiftDate = Carbon::parse($shift->shift_date)->toDateString();

            $start = Carbon::parse($shiftDate . ' ' . $shift->start_time);
            $end = Carbon::parse($shiftDate . ' ' . $shift->end_time);

            // Support shifts that continue past midnight.
            if ($end->lte($start)) {
                $end->addDay();
            }

            $breakMinutes = (int) ($shift->break_minutes ?? 0);
            $workedSeconds = max(
                0,
                $end->timestamp - $start->timestamp - ($breakMinutes * 60)
            );

            $shiftDetails = [
                'assignment_id' => $assignment->assignment_id,
                'shift_id' => $shift->shift_id,
                'date' => $shiftDate,
                'start_time' => $start->format('g:i A'),
                'end_time' => $end->format('g:i A'),
                'break_minutes' => $breakMinutes,
                'hours' => round($workedSeconds / 3600, 2),
                'hours_label' => number_format($workedSeconds / 3600, 1) . ' hours',
            ];

            $scheduleData[$shiftDate] ??= [
                'status' => 'work',
                'shifts' => [],
            ];

            $scheduleData[$shiftDate]['shifts'][] = $shiftDetails;
            $scheduleShifts->push($shiftDetails);
        }

        /*
         * Collect every date covered by an approved leave request.
         * These dates are shown separately from scheduled work days.
         */
        $approvedLeaveRequests = $employee->leaveRequests()
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->get(['start_date', 'end_date']);

        $approvedLeaveDates = [];

        foreach ($approvedLeaveRequests as $leaveRequest) {
            $leaveStart = Carbon::parse($leaveRequest->start_date);
            $leaveEnd = Carbon::parse($leaveRequest->end_date);

            // Ignore dates before today only for display? No. Keep the full
            // approved range so employees can browse their schedule history.
            for (
                $date = $leaveStart->copy();
                $date->lte($leaveEnd);
                $date->addDay()
            ) {
                $approvedLeaveDates[] = $date->toDateString();
            }
        }

        $approvedLeaveDates = array_values(array_unique($approvedLeaveDates));
        sort($approvedLeaveDates);

        /*
         * Upcoming shifts and the next shift are based on today's date.
         */
        $upcomingShifts = $scheduleShifts
            ->filter(function ($shift) use ($today) {
                return $shift['date'] >= $today;
            })
            ->take(3)
            ->values();

        $nextShift = $upcomingShifts->first();

        /*
         * Monthly totals for the month currently displayed when the page
         * first loads. The calendar can recalculate these when navigating.
         */
        $monthStart = now()->copy()->startOfMonth();
        $monthEnd = now()->copy()->endOfMonth();

        $monthlyShiftDates = $scheduleShifts
            ->filter(function ($shift) use ($monthStart, $monthEnd) {
                return $shift['date'] >= $monthStart->toDateString()
                    && $shift['date'] <= $monthEnd->toDateString();
            })
            ->pluck('date')
            ->unique()
            ->values();

        $monthlyLeaveDates = collect($approvedLeaveDates)
            ->filter(function ($date) use ($monthStart, $monthEnd) {
                return $date >= $monthStart->toDateString()
                    && $date <= $monthEnd->toDateString();
            })
            ->values();

        $monthlyStats = [
            'scheduled_shifts' => $scheduleShifts
                ->filter(function ($shift) use ($monthStart, $monthEnd) {
                    return $shift['date'] >= $monthStart->toDateString()
                        && $shift['date'] <= $monthEnd->toDateString();
                })
                ->count(),
            'days_off' => max(
                0,
                $monthStart->daysInMonth
                    - $monthlyShiftDates->count()
                    - $monthlyLeaveDates->diff($monthlyShiftDates)->count()
            ),
            'approved_leave' => $monthlyLeaveDates->count(),
        ];

        $currentMonth = now()->month - 1;
        $currentYear = now()->year;

        return view('employee.my-schedule', compact(
            'employee',
            'scheduleData',
            'approvedLeaveDates',
            'upcomingShifts',
            'nextShift',
            'monthlyStats',
            'currentMonth',
            'currentYear'
        ));
    }

    // Display the logged-in employee's processed payslips.
    public function payslips()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $payrolls = app(PayrollController::class)
            ->employeePayslips($employee->employee_id);

        return view('employee.payslips', compact('employee', 'payrolls'));
    }

    /*
     * Display the employee management page.
     */
    public function index()
    {
        $employees = Employee::with('user')->get();
        $departments = Department::all();

        return view('admin.add-edit-employee', compact(
            'employees',
            'departments'
        ));
    }

    /*
     * Display the employee management page with a selected employee loaded.
     */
    public function edit($id)
    {
        $employees = Employee::with('user')->get();
        $departments = Department::all();

        $selectedEmployee = Employee::with('user')
            ->findOrFail($id);

        return view('admin.add-edit-employee', compact(
            'employees',
            'departments',
            'selectedEmployee'
        ));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'department_id' => 'required|exists:departments,department_id',
            'designation' => 'nullable|string|max:255',
            'base_salary' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'pay_type' => 'required|in:Hourly,Salaried',
            'annual_leave_allowance' => 'nullable|numeric|min:0|max:999.99',
        ]);

        $temporaryPassword = Str::random(12);

        DB::transaction(function () use ($validatedData, $temporaryPassword) {
            $user = User::create([
                    'first_name' => $validatedData['first_name'],
                'last_name' => $validatedData['last_name'],
                'email' => $validatedData['email'],
                'password' => Hash::make($temporaryPassword),
                'role' => 'Employee',
            ]);

            Employee::create([
                'user_id' => $user->user_id,
                'department_id' => $validatedData['department_id'] ?? null,
                'designation' => $validatedData['designation'] ?? null,
                'base_salary' => $validatedData['base_salary'] ?? 0,
                'hourly_rate' => $validatedData['hourly_rate'] ?? 0,
                'pay_type' => $validatedData['pay_type'],
                'annual_leave_allowance' => $validatedData['annual_leave_allowance'] ?? 12,
            ]);
        });

        return redirect()->back()
            ->with('success', 'Employee added successfully.')
            ->with('temporaryPassword', $temporaryPassword);
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $validatedData = $request->validate([
            'department_id' => 'required|exists:departments,department_id',
            'designation' => 'nullable|string|max:255',
            'base_salary' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'pay_type' => 'required|in:Hourly,Salaried',
            'annual_leave_allowance' => 'sometimes|numeric|min:0|max:999.99',
        ]);

        $employee->update($validatedData);

        return redirect()->back()
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy($id)
    {
        $employee = Employee::findOrFail($id);
        $employee->delete();

        return redirect()->back();
    }

    public function resumeWork()
    {
        $employee = Employee::where('user_id', Auth::id())
            ->firstOrFail();

        $attendance = Attendance::where(
            'employee_id',
            $employee->employee_id
        )
            ->whereDate('clock_in', now()->toDateString())
            ->whereNull('clock_out')
            ->first();

        if (!$attendance) {
            return redirect()->back()
                ->with('error', 'You are not currently clocked in.');
        }

        if (!$attendance->break_started_at) {
            return redirect()->back()
                ->with('error', 'You are not currently on break.');
        }

        $breakStart = Carbon::parse($attendance->break_started_at);

        $breakSeconds = max(
            0,
            now()->timestamp - $breakStart->timestamp
        );

        $totalBreakSeconds = (int) $attendance->break_seconds
            + $breakSeconds;

        $attendance->update([
            'break_seconds' => $totalBreakSeconds,
            'break_minutes' => intdiv($totalBreakSeconds, 60),
            'break_started_at' => null,
        ]);

        return redirect()->back()
            ->with('success', 'Your break has ended. Welcome back!');
    }
}
