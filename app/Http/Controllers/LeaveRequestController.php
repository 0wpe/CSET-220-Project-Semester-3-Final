<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeaveRequestController extends Controller
{
    private const ANNUAL_LEAVE_ALLOWANCE = 12;

    /**
     * Display leave requests for the authenticated user.
     */
    public function index()
    {
        $user = Auth::user();

        // ADMIN SIDE
        if ($user && $user->role === 'Admin') {
            $leaveRequests = LeaveRequest::with([
                'employee.user',
                'employee.department',
                'reviewer',
            ])
                ->orderByDesc('submitted_at')
                ->orderByDesc('request_id')
                ->get();

            // Calculate scheduled working days for all requests.
            if ($leaveRequests->isNotEmpty()) {
                $employeeIds = $leaveRequests
                    ->pluck('employee_id')
                    ->unique()
                    ->values();

                $firstDate = $leaveRequests->min(
                    fn ($request) => $request->start_date->toDateString()
                );

                $lastDate = $leaveRequests->max(
                    fn ($request) => $request->end_date->toDateString()
                );

                // Retrieve published scheduled dates for the employees.
                $scheduledDatesByEmployee = DB::table('ShiftAssignments')
                    ->join(
                        'Shifts',
                        'ShiftAssignments.shift_id',
                        '=',
                        'Shifts.shift_id'
                    )
                    ->join(
                        'Schedules',
                        'Shifts.schedule_id',
                        '=',
                        'Schedules.schedule_id'
                    )
                    ->whereIn('ShiftAssignments.employee_id', $employeeIds)
                    ->where('Schedules.status', 'Published')
                    ->whereDate('Shifts.shift_date', '>=', $firstDate)
                    ->whereDate('Shifts.shift_date', '<=', $lastDate)
                    ->select(
                        'ShiftAssignments.employee_id',
                        'Shifts.shift_date'
                    )
                    ->distinct()
                    ->get()
                    ->groupBy('employee_id')
                    ->map(function ($dates) {
                        return $dates->pluck('shift_date')
                            ->map(fn ($date) => Carbon::parse($date)->toDateString())
                            ->unique()
                            ->values();
                    });

                // Attach the working-day count to each leave request.
                foreach ($leaveRequests as $leaveRequest) {
                    $startDate = $leaveRequest->start_date->toDateString();
                    $endDate = $leaveRequest->end_date->toDateString();

                    $scheduledDates = $scheduledDatesByEmployee->get(
                        $leaveRequest->employee_id,
                        collect()
                    );

                    $workingDays = $scheduledDates
                        ->filter(fn ($date) => $date >= $startDate && $date <= $endDate)
                        ->count();

                    $leaveRequest->setAttribute(
                        'scheduled_work_days',
                        $workingDays
                    );
                }
            }

            return view('admin.leave-requests', [
                'leaveRequests' => $leaveRequests,
            ]);
        }

        // EMPLOYEE SIDE
        $employee = Employee::where('user_id', Auth::id())->first();

        if (!$employee) {
            return redirect()->route('employee.dashboard')
                ->withErrors(['error' => 'Employee profile could not be found.']);
        }

        $recentRequests = LeaveRequest::where(
            'employee_id',
            $employee->employee_id
        )
            ->orderByDesc('submitted_at')
            ->orderByDesc('request_id')
            ->take(5)
            ->get();

        $currentYear = Carbon::today()->year;

        $annualLeaveAllowance = self::ANNUAL_LEAVE_ALLOWANCE;

        $annualLeaveUsed = $this->annualLeaveUsedForYear(
            $employee->employee_id,
            $currentYear
        );

        $annualLeaveRemaining = max(
            0,
            $annualLeaveAllowance - $annualLeaveUsed
        );

        $annualLeaveRenewalDate = Carbon::create(
            $currentYear + 1,
            1,
            1
        );

        // All dates on which this employee has an assigned shift
        // belonging to a published schedule.
        $scheduledWorkDates = $this->getScheduledWorkDates(
            $employee->employee_id
        );

        return view('employee.leave-requests', [
            'employee' => $employee,
            'recentRequests' => $recentRequests,
            'annualLeaveAllowance' => $annualLeaveAllowance,
            'annualLeaveUsed' => $annualLeaveUsed,
            'annualLeaveRemaining' => $annualLeaveRemaining,
            'annualLeaveRenewalDate' => $annualLeaveRenewalDate,
            'scheduledWorkDates' => $scheduledWorkDates,
        ]);
    }

    /**
     * Submit a new employee leave request.
     */
    public function store(Request $request)
    {
        // EMPLOYEE SIDE
        $validated = $request->validate([
            'leave_type' => 'required|in:Annual Leave,Personal Leave,Sick Leave,Unpaid Leave',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string|max:500',
        ]);

        $employee = Employee::where('user_id', Auth::id())->firstOrFail();

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->startOfDay();

        // Prevent overlapping pending or approved requests.
        $hasOverlap = LeaveRequest::where(
            'employee_id',
            $employee->employee_id
        )
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($hasOverlap) {
            return back()
                ->withInput()
                ->withErrors([
                    'error' => 'You already have a pending or approved leave request covering some of these dates.',
                ]);
        }

        // A request must include at least one scheduled working day.
        $requestedWorkDates = $this->getScheduledWorkDates(
            $employee->employee_id,
            $startDate->toDateString(),
            $endDate->toDateString()
        );

        if (empty($requestedWorkDates)) {
            return back()
                ->withInput()
                ->withErrors([
                    'error' => 'The selected dates do not contain any scheduled working days.',
                ]);
        }

        // Annual leave cannot exceed the remaining allowance
        // in any calendar year covered by the request.
        if ($validated['leave_type'] === 'Annual Leave') {
            $allowanceError = $this->checkAnnualLeaveAllowance(
                $employee->employee_id,
                $startDate,
                $endDate
            );

            if ($allowanceError) {
                return back()
                    ->withInput()
                    ->withErrors(['error' => $allowanceError]);
            }
        }

        try {
            DB::transaction(function () use (
                $employee,
                $validated,
                $startDate,
                $endDate
            ) {
                LeaveRequest::create([
                    'employee_id' => $employee->employee_id,
                    'leave_type' => $validated['leave_type'],
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'status' => 'Pending',
                    'reviewed_by' => null,
                    'submitted_at' => now(),
                    'reason' => $validated['reason'] ?? null,
                ]);
            });
        } catch (\Throwable $e) {
            Log::error(
                'Failed to store leave request: ' . $e->getMessage()
            );

            return back()
                ->withInput()
                ->withErrors([
                    'error' => 'Unable to save leave request. Please try again.',
                ]);
        }

        return redirect()
            ->route('employee.leave-requests.index')
            ->with('success', 'Leave request submitted successfully.');
    }

    /**
     * Approve or reject an employee leave request.
     */
    public function update(Request $request, LeaveRequest $leaveRequest)
    {
        // ADMIN SIDE
        $validated = $request->validate([
            'status' => 'required|in:Approved,Rejected',
        ]);

        $user = Auth::user();

        $admin = Admin::where(
            'user_id',
            $user->user_id ?? $user->id
        )->first();

        if (!$admin) {
            return back()->withErrors([
                'error' => 'Your administrator profile could not be found.',
            ]);
        }

        if ($leaveRequest->status !== 'Pending') {
            return back()->withErrors([
                'error' => 'This leave request has already been reviewed.',
            ]);
        }

        // Check for conflicts before approving.
        if ($validated['status'] === 'Approved') {
            $hasApprovedOverlap = LeaveRequest::where(
                'employee_id',
                $leaveRequest->employee_id
            )
                ->where('request_id', '!=', $leaveRequest->request_id)
                ->where('status', 'Approved')
                ->whereDate(
                    'start_date',
                    '<=',
                    $leaveRequest->end_date
                )
                ->whereDate(
                    'end_date',
                    '>=',
                    $leaveRequest->start_date
                )
                ->exists();

            if ($hasApprovedOverlap) {
                return back()->withErrors([
                    'error' => 'This request overlaps with another approved leave request.',
                ]);
            }

            // Recheck the annual allowance at approval time.
            // This prevents multiple pending requests from exceeding
            // the employee's allowance when approved separately.
            if ($leaveRequest->leave_type === 'Annual Leave') {
                $allowanceError = $this->checkAnnualLeaveAllowance(
                    $leaveRequest->employee_id,
                    Carbon::parse($leaveRequest->start_date),
                    Carbon::parse($leaveRequest->end_date),
                    $leaveRequest->request_id
                );

                if ($allowanceError) {
                    return back()->withErrors([
                        'error' => $allowanceError,
                    ]);
                }
            }
        }

        try {
            DB::transaction(function () use (
                $leaveRequest,
                $validated,
                $admin
            ) {
                $leaveRequest->update([
                    'status' => $validated['status'],
                    'reviewed_by' => $admin->admin_id,
                ]);
            });
        } catch (\Throwable $e) {
            Log::error(
                'Failed to update leave request status: ' . $e->getMessage()
            );

            return back()->withErrors([
                'error' => 'Unable to update leave request status. Please try again.',
            ]);
        }

        return back()->with(
            'success',
            "Leave request marked as {$validated['status']}."
        );
    }

    /**
     * Get unique scheduled working dates for an employee.
     *
     * Only assignments belonging to Published schedules count.
     */
    private function getScheduledWorkDates(
        int $employeeId,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $query = DB::table('ShiftAssignments')
            ->join(
                'Shifts',
                'ShiftAssignments.shift_id',
                '=',
                'Shifts.shift_id'
            )
            ->join(
                'Schedules',
                'Shifts.schedule_id',
                '=',
                'Schedules.schedule_id'
            )
            ->where(
                'ShiftAssignments.employee_id',
                $employeeId
            )
            ->where('Schedules.status', 'Published')
            ->select('Shifts.shift_date')
            ->distinct()
            ->orderBy('Shifts.shift_date');

        if ($startDate) {
            $query->whereDate('Shifts.shift_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('Shifts.shift_date', '<=', $endDate);
        }

        return $query->pluck('shift_date')
            ->map(function ($date) {
                return Carbon::parse($date)->toDateString();
            })
            ->values()
            ->all();
    }

    /**
     * Calculate approved annual leave used in a calendar year.
     *
     * Only scheduled working dates count.
     */
    private function annualLeaveUsedForYear(
        int $employeeId,
        int $year,
        ?int $excludeRequestId = null
    ): int {
        $yearStart = Carbon::create($year, 1, 1)->toDateString();
        $yearEnd = Carbon::create($year, 12, 31)->toDateString();

        $query = LeaveRequest::where('employee_id', $employeeId)
            ->where('leave_type', 'Annual Leave')
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $yearEnd)
            ->whereDate('end_date', '>=', $yearStart);

        if ($excludeRequestId !== null) {
            $query->where('request_id', '!=', $excludeRequestId);
        }

        $approvedRequests = $query->get([
            'start_date',
            'end_date',
        ]);

        if ($approvedRequests->isEmpty()) {
            return 0;
        }

        $scheduledDates = $this->getScheduledWorkDates(
            $employeeId,
            $yearStart,
            $yearEnd
        );

        $usedDates = [];

        foreach ($scheduledDates as $date) {
            foreach ($approvedRequests as $approvedRequest) {
                $requestStart = Carbon::parse(
                    $approvedRequest->start_date
                )->toDateString();

                $requestEnd = Carbon::parse(
                    $approvedRequest->end_date
                )->toDateString();

                if ($date >= $requestStart && $date <= $requestEnd) {
                    $usedDates[$date] = true;
                    break;
                }
            }
        }

        return count($usedDates);
    }

    /**
     * Check annual leave usage against the 12-day allowance
     * for every calendar year covered by a request.
     */
    private function checkAnnualLeaveAllowance(
        int $employeeId,
        Carbon $startDate,
        Carbon $endDate,
        ?int $excludeRequestId = null
    ): ?string {
        for (
            $year = $startDate->year;
            $year <= $endDate->year;
            $year++
        ) {
            $yearStart = Carbon::create($year, 1, 1)->startOfDay();
            $yearEnd = Carbon::create($year, 12, 31)->startOfDay();

            $periodStart = $startDate->greaterThan($yearStart)
                ? $startDate
                : $yearStart;

            $periodEnd = $endDate->lessThan($yearEnd)
                ? $endDate
                : $yearEnd;

            $requestedDates = $this->getScheduledWorkDates(
                $employeeId,
                $periodStart->toDateString(),
                $periodEnd->toDateString()
            );

            $requestedDays = count($requestedDates);

            if ($requestedDays === 0) {
                continue;
            }

            $usedDays = $this->annualLeaveUsedForYear(
                $employeeId,
                $year,
                $excludeRequestId
            );

            $remainingDays = max(
                0,
                self::ANNUAL_LEAVE_ALLOWANCE - $usedDays
            );

            if ($requestedDays > $remainingDays) {
                return "Your annual leave request includes {$requestedDays} scheduled working days in {$year}, but you only have {$remainingDays} annual leave days remaining.";
            }
        }

        return null;
    }
}
