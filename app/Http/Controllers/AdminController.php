<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Admin;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\Department;
use App\Models\Payroll;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\PayChangeHistory;

class AdminController extends Controller
{

    public function dashboard()
    {
        $employees = Employee::with(['user', 'department'])->get();

        $employeeCount = Employee::count();

        $onClockCount = Attendance::whereNull('clock_out')
            ->distinct()
            ->count('employee_id');

        $onLeaveCount = LeaveRequest::where('status', 'Approved')
            ->whereDate('start_date', '<=', now()->toDateString())
            ->whereDate('end_date', '>=', now()->toDateString())
            ->distinct()
            ->count('employee_id');

        // Retrieve actual pending leave requests.
        $pendingLeaveRequests = LeaveRequest::with([
            'employee.user',
        ])
            ->where('status', 'Pending')
            ->orderBy('submitted_at', 'desc')
            ->get();

        $pendingLeaveCount = $pendingLeaveRequests->count();

        return view('admin.dashboard', compact(
            'employees',
            'employeeCount',
            'onClockCount',
            'onLeaveCount',
            'pendingLeaveRequests',
            'pendingLeaveCount'
        ));
    }


    public function employees()
    {
        $employees = Employee::with(['user', 'department'])->get();

        $departments = Department::all();

        return view('admin.add-edit-employee', compact('employees', 'departments'));
    }

    public function profile()
    {
        $user = Auth::user();

        $admin = Admin::with('user')
            ->where('user_id', $user->user_id)
            ->firstOrFail();

        return view('admin.profile-view', compact('admin'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:255'],
            'hire_date' => ['nullable', 'date'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'department_id' => ['required', 'exists:departments,department_id'],
            'designation' => ['required', 'string', 'max:255'],
            'base_salary' => ['nullable', 'required_if:pay_type,Salaried', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'required_if:pay_type,Hourly', 'numeric', 'min:0'],
            'pay_type' => ['required', 'in:Hourly,Salaried'],
            'annual_leave_allowance' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
        ]);

        $temporaryPassword = Str::random(12);
        $profilePicture = $request->file('profile_picture')?->store('profile-pictures', 'public');

        try {
            DB::transaction(function () use ($validatedData, $temporaryPassword, $profilePicture) {
                $user = User::create([
                    'first_name' => $validatedData['first_name'],
                    'last_name' => $validatedData['last_name'],
                    'email' => $validatedData['email'],
                    'password' => Hash::make($temporaryPassword),
                    'phone_number' => $validatedData['phone_number'] ?? null,
                    'location' => $validatedData['location'] ?? null,
                    'hire_date' => $validatedData['hire_date'] ?? null,
                    'profile_picture' => $profilePicture,
                    'role' => 'Employee',
                ]);

                Employee::create([
                    'user_id' => $user->user_id,
                    'department_id' => $validatedData['department_id'],
                    'designation' => $validatedData['designation'],
                    'base_salary' => $validatedData['pay_type'] === 'Salaried'
                        ? $validatedData['base_salary']
                        : 0,
                    'hourly_rate' => $validatedData['pay_type'] === 'Hourly'
                        ? $validatedData['hourly_rate']
                        : 0,
                    'pay_type' => $validatedData['pay_type'],
                    'annual_leave_allowance' => $validatedData['annual_leave_allowance'] ?? 12,
                ]);
            });
        } catch (\Throwable $exception) {
            if ($profilePicture) {
                Storage::disk('public')->delete($profilePicture);
            }

            throw $exception;
        }

        return redirect()->back()
            ->with('success', 'Employee added successfully.')
            ->with('temporaryPassword', $temporaryPassword);
    }

    public function update(Request $request, $id)
    {
        $employee = Employee::with('user')->findOrFail($id);

        $validatedData = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id, 'user_id'),
            ],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:255'],
            'hire_date' => ['nullable', 'date'],
            'department_id' => ['required', 'exists:departments,department_id'],
            'designation' => ['required', 'string', 'max:255'],
            'base_salary' => ['nullable', 'required_if:pay_type,Salaried', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'required_if:pay_type,Hourly', 'numeric', 'min:0'],
            'pay_type' => ['required', 'in:Hourly,Salaried'],
            'annual_leave_allowance' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_profile_picture' => ['nullable', 'boolean'],
        ]);

        $admin = Admin::where('user_id', Auth::user()->user_id)->firstOrFail();
        $oldProfilePicture = $employee->user->profile_picture;
        $newProfilePicture = $oldProfilePicture;

        if ($request->hasFile('profile_picture')) {
            $newProfilePicture = $request->file('profile_picture')
                ->store('profile-pictures', 'public');
        } elseif ($request->boolean('remove_profile_picture')) {
            $newProfilePicture = null;
        }

        $newPayType = $validatedData['pay_type'];
        $newBaseSalary = $newPayType === 'Salaried'
            ? (float) $validatedData['base_salary']
            : 0.0;
        $newHourlyRate = $newPayType === 'Hourly'
            ? (float) $validatedData['hourly_rate']
            : 0.0;

        $oldPayType = $employee->pay_type;
        $oldBaseSalary = (float) $employee->base_salary;
        $oldHourlyRate = (float) $employee->hourly_rate;
        $payChanged = $oldPayType !== $newPayType
            || $oldBaseSalary !== $newBaseSalary
            || $oldHourlyRate !== $newHourlyRate;

        try {
            DB::transaction(function () use (
                $employee,
                $validatedData,
                $admin,
                $newProfilePicture,
                $oldProfilePicture,
                $newPayType,
                $newBaseSalary,
                $newHourlyRate,
                $payChanged,
                $oldPayType,
                $oldBaseSalary,
                $oldHourlyRate
            ) {
                $userUpdates = [
                    'first_name' => $validatedData['first_name'],
                    'last_name' => $validatedData['last_name'],
                    'email' => $validatedData['email'],
                    'phone_number' => $validatedData['phone_number'] ?? null,
                    'location' => $validatedData['location'] ?? null,
                    'hire_date' => $validatedData['hire_date'] ?? null,
                ];

                if ($newProfilePicture !== $oldProfilePicture) {
                    $userUpdates['profile_picture'] = $newProfilePicture;
                }

                if (!empty($validatedData['password'])) {
                    $userUpdates['password'] = Hash::make($validatedData['password']);
                }

                $employee->user->update($userUpdates);

                $employee->update([
                    'department_id' => $validatedData['department_id'],
                    'designation' => $validatedData['designation'],
                    'base_salary' => $newBaseSalary,
                    'hourly_rate' => $newHourlyRate,
                    'pay_type' => $newPayType,
                    'annual_leave_allowance' => $validatedData['annual_leave_allowance'] ?? 12,
                ]);

                if ($payChanged) {
                    PayChangeHistory::create([
                        'employee_id' => $employee->employee_id,
                        'old_pay_type' => $oldPayType,
                        'new_pay_type' => $newPayType,
                        'old_hourly_rate' => $oldHourlyRate,
                        'new_hourly_rate' => $newHourlyRate,
                        'old_base_salary' => $oldBaseSalary,
                        'new_base_salary' => $newBaseSalary,
                        'changed_by' => $admin->admin_id,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newProfilePicture && $newProfilePicture !== $oldProfilePicture) {
                Storage::disk('public')->delete($newProfilePicture);
            }

            throw $exception;
        }

        if ($oldProfilePicture && $oldProfilePicture !== $newProfilePicture) {
            Storage::disk('public')->delete($oldProfilePicture);
        }

        return redirect()
            ->back()
            ->with('success', 'Employee updated successfully.');
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'location' => ['nullable', 'string', 'max:255'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_profile_picture' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $oldProfilePicture = $user->profile_picture;
        $newProfilePicture = $oldProfilePicture;

        if ($request->hasFile('profile_picture')) {
            $newProfilePicture = $request->file('profile_picture')
                ->store('profile-pictures', 'public');
        } elseif ($request->boolean('remove_profile_picture')) {
            $newProfilePicture = null;
        }

        $userUpdates = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'] ?? null,
            'location' => $validated['location'] ?? null,
            'profile_picture' => $newProfilePicture,
        ];

        if (!empty($validated['password'])) {
            $userUpdates['password'] = Hash::make($validated['password']);
        }

        try {
            $user->update($userUpdates);
        } catch (\Throwable $exception) {
            if ($newProfilePicture && $newProfilePicture !== $oldProfilePicture) {
                Storage::disk('public')->delete($newProfilePicture);
            }

            throw $exception;
        }

        if ($oldProfilePicture && $oldProfilePicture !== $newProfilePicture) {
            Storage::disk('public')->delete($oldProfilePicture);
        }

        return redirect()
            ->route('admin.profile')
            ->with('success', 'Profile updated successfully.');
    }

    public function destroy($id)
    {
        $employee = Employee::with('user')->findOrFail($id);
        $profilePicture = $employee->user->profile_picture;

        DB::transaction(function () use ($employee) {

            DB::table('attendance')
                ->where('employee_id', $employee->employee_id)
                ->delete();

            DB::table('payroll')
                ->where('employee_id', $employee->employee_id)
                ->delete();

            DB::table('paychangehistory')
                ->where('employee_id', $employee->employee_id)
                ->delete();

            DB::table('leaverequest')
                ->where('employee_id', $employee->employee_id)
                ->delete();

            DB::table('shiftassignments')
                ->where('employee_id', $employee->employee_id)
                ->delete();

            $userId = $employee->user_id;

            $employee->delete();

            User::where('user_id', $userId)->delete();
        });

        if ($profilePicture) {
            Storage::disk('public')->delete($profilePicture);
        }

        return redirect()->back()->with('success', 'Employee permanently deleted.');
    }

    public function profileView($id)
    {
        $employee = Employee::with(['user', 'department'])
            ->findOrFail($id);

        return view('admin.profile-view', compact('employee'));
    }

    public function attendance(Request $request)
    {
        $validated = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
            'department_id' => 'nullable|integer|exists:departments,department_id',
        ]);

        $selectedDate = $validated['date'] ?? now()->toDateString();

        $selectedDepartment = $validated['department_id'] ?? null;

        // Load departments for the department filter.
        $departments = Department::orderBy('department_name')->get();

        // Load employees assigned to published shifts on the selected date.
        $assignmentsQuery = ShiftAssignment::with([
            'employee.user',
            'employee.department',
            'shift',
        ])
            ->whereHas('shift', function ($query) use ($selectedDate) {
                $query->whereDate('shift_date', $selectedDate)
                    ->whereHas('schedule', function ($scheduleQuery) {
                        $scheduleQuery->where('status', 'Published');
                    });
            });

        // Apply the department filter when one is selected.
        if ($selectedDepartment) {
            $assignmentsQuery->whereHas('employee', function ($query) use ($selectedDepartment) {
                $query->where('department_id', $selectedDepartment);
            });
        }

        $assignments = $assignmentsQuery
            ->orderBy('employee_id')
            ->get();

        // Retrieve attendance records for the selected shift assignments.
        $attendanceRecords = \App\Models\Attendance::whereIn(
            'assignment_id',
            $assignments->pluck('assignment_id')
        )->get()->keyBy('assignment_id');

        $now = now();

        // Build the attendance information displayed on the page.
        $attendanceData = $assignments->map(function ($assignment) use (
            $attendanceRecords,
            $now,
            $selectedDate
        ) {
            $employee = $assignment->employee;

            if (!$employee) {
                return null;
            }

            $user = $employee->user;

            $attendance = $attendanceRecords->get(
                $assignment->assignment_id
            );

            $firstName = $user->first_name ?? '';
            $lastName = $user->last_name ?? '';

            $employeeName = trim($firstName . ' ' . $lastName);

            if ($employeeName === '') {
                $employeeName = 'Employee #' . $employee->employee_id;
            }

            $initials = strtoupper(
                (mb_substr($firstName, 0, 1) ?: '') .
                (mb_substr($lastName, 0, 1) ?: '')
            );

            if ($initials === '') {
                $initials = 'E';
            }

            $departmentName = $employee->department->department_name
                ?? 'Unassigned';

            $clockInTime = null;
            $clockOutTime = null;
            $workedSeconds = 0;

            $status = 'Absent';

            if ($attendance && $attendance->clock_in) {
                $clockIn = \Carbon\Carbon::parse($attendance->clock_in);

                $clockOut = $attendance->clock_out
                    ? \Carbon\Carbon::parse($attendance->clock_out)
                    : $now->copy();

                // Do not count time beyond the current time.
                if ($clockOut->gt($now)) {
                    $clockOut = $now->copy();
                }

                $completedBreakSeconds = (int) $attendance->break_seconds;

                // Support older attendance records that only have break_minutes.
                if (
                    $completedBreakSeconds === 0 &&
                    (int) $attendance->break_minutes > 0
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

                // Exclude an active break from worked time.
                if (
                    $attendance->break_started_at &&
                    !$attendance->clock_out
                ) {
                    $activeBreakSeconds = max(
                        0,
                        $now->timestamp -
                            \Carbon\Carbon::parse(
                                $attendance->break_started_at
                            )->timestamp
                    );

                    $workedSeconds = max(
                        0,
                        $workedSeconds - $activeBreakSeconds
                    );
                }

                $clockInTime = $clockIn->format('H:i');

                $clockOutTime = $attendance->clock_out
                    ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i')
                    : null;

                $status = $attendance->clock_out
                    ? 'Present'
                    : 'Clocked in';
            }

            // Format worked time as hours and minutes.
            $workedMinutes = intdiv($workedSeconds, 60);

            $hours = intdiv($workedMinutes, 60);
            $minutes = $workedMinutes % 60;

            $formattedHours = $hours . 'h ' .
                str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) . 'm';

            return (object) [
                'employee_id' => $employee->employee_id,
                'employee_name' => $employeeName,
                'initials' => $initials,
                'department' => $departmentName,
                'clock_in' => $clockInTime,
                'clock_out' => $clockOutTime,
                'hours' => $formattedHours,
                'status' => $status,
            ];
        })->filter()->values();

        // Attendance summary.
        $employeeCount = $attendanceData->count();

        $presentCount = $attendanceData
            ->whereIn('status', ['Present', 'Clocked in'])
            ->count();

        $absentCount = $attendanceData
            ->where('status', 'Absent')
            ->count();

        $clockedInCount = $attendanceData
            ->where('status', 'Clocked in')
            ->count();

        // Employees who are currently clocked in.
        $clockedInEmployees = $attendanceData
            ->where('status', 'Clocked in')
            ->values();

        return view('admin.view-attendance', compact(
            'departments',
            'selectedDate',
            'selectedDepartment',
            'attendanceData',
            'employeeCount',
            'presentCount',
            'absentCount',
            'clockedInCount',
            'clockedInEmployees'
        ));
    }

    public function payroll(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'employee_id' => 'nullable|integer',
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');

        $monthDate = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $month . '-01'
        )->startOfMonth();

        // Load payroll records that already exist for the selected month.
        $payrollRecords = Payroll::whereYear('payroll_month', $monthDate->year)
            ->whereMonth('payroll_month', $monthDate->month)
            ->get()
            ->keyBy('employee_id');

        // Load employees and their associated user accounts.
        $employees = Employee::with('user')
            ->orderBy('employee_id')
            ->get();

        $payrollController = app(PayrollController::class);

        // Build the payroll information shown for each employee.
        $employeePayrolls = $employees->map(function ($employee) use (
            $payrollRecords,
            $monthDate,
            $payrollController
        ) {
            $record = $payrollRecords->get($employee->employee_id);

            $calculationError = null;

            if ($record) {
                $regularHours = (float) $record->regular_hours;
                $overtimeHours = (float) $record->overtime_hours;
                $grossPay = (float) $record->gross_pay;
                $deductions = (float) $record->deductions;
                $netPay = (float) $record->net_pay;

                $isGenerated = true;
                $isProcessed = (bool) $record->is_processed;

                $status = $isProcessed ? 'Processed' : 'Pending';

                $payrollId = $record->payroll_id;
            } else {
                // Calculate a preview without saving a payroll record.
                try {
                    $calculation = $payrollController->calculateEmployeePay(
                        $employee->employee_id,
                        $monthDate->copy()
                    );

                    $regularHours = (float) ($calculation['regular_hours'] ?? 0);
                    $overtimeHours = (float) ($calculation['overtime_hours'] ?? 0);
                    $grossPay = (float) ($calculation['gross_pay'] ?? 0);
                    $deductions = (float) ($calculation['deductions'] ?? 0);
                    $netPay = (float) ($calculation['net_pay'] ?? 0);
                } catch (\Throwable $exception) {
                    $regularHours = 0;
                    $overtimeHours = 0;
                    $grossPay = 0;
                    $deductions = 0;
                    $netPay = 0;

                    $calculationError = $exception->getMessage();
                }

                $isGenerated = false;
                $isProcessed = false;
                $status = $calculationError ? 'Unavailable' : 'Not generated';
                $payrollId = null;
            }

            $firstName = $employee->user->first_name ?? '';
            $lastName = $employee->user->last_name ?? '';

            $employeeName = trim($firstName . ' ' . $lastName);

            if ($employeeName === '') {
                $employeeName = 'Employee #' . $employee->employee_id;
            }

            return (object) [
                'employee' => $employee,
                'employee_id' => $employee->employee_id,
                'employee_name' => $employeeName,
                'payroll_id' => $payrollId,
                'regular_hours' => $regularHours,
                'overtime_hours' => $overtimeHours,
                'gross_pay' => $grossPay,
                'deductions' => $deductions,
                'net_pay' => $netPay,
                'is_generated' => $isGenerated,
                'is_processed' => $isProcessed,
                'status' => $status,
                'calculation_error' => $calculationError,
            ];
        });

        // Calculate the summary values for the selected month.
        $totalNetPayroll = $employeePayrolls->sum('net_pay');

        $employeeCount = $employeePayrolls->count();

        $processedCount = $employeePayrolls
            ->where('is_processed', true)
            ->count();

        $pendingCount = $employeePayrolls
            ->filter(function ($employeePayroll) {
                return $employeePayroll->is_generated
                    && !$employeePayroll->is_processed;
            })
            ->count();

        $notGeneratedCount = $employeePayrolls
            ->where('is_generated', false)
            ->whereNull('calculation_error')
            ->count();

        $unavailableCount = $employeePayrolls
            ->filter(function ($employeePayroll) {
                return !empty($employeePayroll->calculation_error);
            })
            ->count();

        // Select the employee requested in the URL, or the first employee.
        $selectedEmployeeId = $validated['employee_id']
            ?? optional($employeePayrolls->first())->employee_id;

        $selectedPayroll = $employeePayrolls->firstWhere(
            'employee_id',
            $selectedEmployeeId
        );

        if (!$selectedPayroll) {
            $selectedPayroll = $employeePayrolls->first();
        }

        $monthLabel = $monthDate->format('F Y');

        return view('admin.payroll-management', compact(
            'employeePayrolls',
            'selectedPayroll',
            'selectedEmployeeId',
            'month',
            'monthDate',
            'monthLabel',
            'totalNetPayroll',
            'employeeCount',
            'processedCount',
            'pendingCount',
            'notGeneratedCount',
            'unavailableCount'
        ));
    }

    // Schedule Management

    public function scheduleManagement(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');

        $monthDate = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $month . '-01'
        );

        $selectedDate = $validated['date'] ?? $monthDate->format('Y-m-01');

        if (\Carbon\Carbon::parse($selectedDate)->format('Y-m') !== $month) {
            $selectedDate = $monthDate->format('Y-m-01');
        }

        $selectedSchedule = Schedule::with('shifts.assignments.employee.user')
            ->whereYear('schedule_month', $monthDate->year)
            ->whereMonth('schedule_month', $monthDate->month)
            ->first();

        $shifts = $selectedSchedule
            ? $selectedSchedule->shifts()
                ->with('assignments.employee.user')
                ->whereDate('shift_date', $selectedDate)
                ->get()
            : collect();

        $employees = Employee::with('user')
            ->orderBy('employee_id')
            ->get();

        $schedules = Schedule::withCount('shifts')
            ->orderBy('schedule_month', 'desc')
            ->get();

        return view('admin.schedule-management', compact(
            'schedules',
            'selectedSchedule',
            'selectedDate',
            'month',
            'monthDate',
            'shifts',
            'employees'
        ));
    }

    public function storeSchedule(Request $request)
    {
        $validated = $request->validate([
            'schedule_month' => 'required|date_format:Y-m',
        ]);

        $user = Auth::user();

        $admin = Admin::where('user_id', $user->user_id)
            ->firstOrFail();

        $scheduleMonth = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $validated['schedule_month'] . '-01'
        )->toDateString();

        $existingSchedule = Schedule::where(
            'schedule_month',
            $scheduleMonth
        )->first();

        if ($existingSchedule) {
            return redirect()
                ->back()
                ->with('error', 'A schedule already exists for this month.');
        }

        Schedule::create([
            'admin_id' => $admin->admin_id,
            'schedule_month' => $scheduleMonth,
            'status' => 'Draft',
        ]);

        return redirect()
            ->to('/admin/schedule-management?month=' . $validated['schedule_month'])
            ->with('success', 'Monthly schedule created successfully.');
    }

    public function storeShift(Request $request, $scheduleId)
    {
        $schedule = Schedule::findOrFail($scheduleId);

        $this->ensureDraftSchedule($schedule);

        $validated = $request->validate([
            'shift_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'break_minutes' => 'required|integer|min:0',
        ]);

        $this->ensureDateWithinScheduleMonth(
            $validated['shift_date'],
            $schedule
        );

        if (strtotime($validated['end_time']) <= strtotime($validated['start_time'])) {
            return redirect()
                ->back()
                ->withErrors([
                    'end_time' => 'The shift end time must be after the start time.',
                ])
                ->withInput();
        }

        Shift::create([
            'schedule_id' => $schedule->schedule_id,
            'shift_date' => $validated['shift_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'break_minutes' => $validated['break_minutes'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Shift created successfully.');
    }

    public function updateShift(Request $request, $shiftId)
    {
        $shift = Shift::with('schedule')->findOrFail($shiftId);

        $this->ensureDraftSchedule($shift->schedule);

        $validated = $request->validate([
            'shift_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'break_minutes' => 'required|integer|min:0',
        ]);

        $this->ensureDateWithinScheduleMonth(
            $validated['shift_date'],
            $shift->schedule
        );

        if (strtotime($validated['end_time']) <= strtotime($validated['start_time'])) {
            return redirect()
                ->back()
                ->withErrors([
                    'end_time' => 'The shift end time must be after the start time.',
                ])
                ->withInput();
        }

        $shift->update([
            'shift_date' => $validated['shift_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'break_minutes' => $validated['break_minutes'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Shift updated successfully.');
    }

    public function destroyShift($shiftId)
    {
        $shift = Shift::with('schedule')->findOrFail($shiftId);

        $this->ensureDraftSchedule($shift->schedule);

        $shift->delete();

        return redirect()
            ->back()
            ->with('success', 'Shift deleted successfully.');
    }

    public function storeShiftAssignment(Request $request, $shiftId)
    {
        $shift = Shift::with('schedule')->findOrFail($shiftId);

        $this->ensureDraftSchedule($shift->schedule);

        $validated = $request->validate([
            'employee_id' => 'required|exists:employee,employee_id',
        ]);

        $existingAssignment = ShiftAssignment::where('shift_id', $shift->shift_id)
            ->where('employee_id', $validated['employee_id'])
            ->exists();

        if ($existingAssignment) {
            return redirect()
                ->back()
                ->with('error', 'This employee is already assigned to this shift.');
        }

        ShiftAssignment::create([
            'shift_id' => $shift->shift_id,
            'employee_id' => $validated['employee_id'],
        ]);

        return redirect()
            ->back()
            ->with('success', 'Employee assigned successfully.');
    }

    public function destroyShiftAssignment($assignmentId)
    {
        $assignment = ShiftAssignment::with('shift.schedule')
            ->findOrFail($assignmentId);

        $this->ensureDraftSchedule($assignment->shift->schedule);

        $assignment->delete();

        return redirect()
            ->back()
            ->with('success', 'Employee removed from shift successfully.');
    }

    public function saveScheduleDraft($scheduleId)
    {
        $schedule = Schedule::findOrFail($scheduleId);

        $this->ensureDraftSchedule($schedule);

        $schedule->update([
            'status' => 'Draft',
        ]);

        return redirect()
            ->back()
            ->with('success', 'Schedule saved as a draft.');
    }

    public function publishSchedule($scheduleId)
    {
        $schedule = Schedule::findOrFail($scheduleId);

        $this->ensureDraftSchedule($schedule);

        $schedule->update([
            'status' => 'Published',
        ]);

        return redirect()
            ->back()
            ->with('success', 'Schedule published successfully.');
    }

    public function reopenSchedule($scheduleId)
    {
        $schedule = Schedule::findOrFail($scheduleId);

        abort_unless(
            $schedule->status === 'Published',
            403,
            'Only published schedules can be reopened.'
        );

        $schedule->update([
            'status' => 'Draft',
        ]);

        return redirect()
            ->back()
            ->with('success', 'Schedule reopened as a draft. You can now edit it.');
    }

    private function ensureDraftSchedule(Schedule $schedule)
    {
        abort_unless(
            $schedule->status === 'Draft',
            403,
            'This schedule has already been published and cannot be edited.'
        );
    }

    private function ensureDateWithinScheduleMonth($date, Schedule $schedule)
    {
        $dateMonth = \Carbon\Carbon::parse($date)->format('Y-m');

        $scheduleMonth = \Carbon\Carbon::parse($schedule->schedule_month)
            ->format('Y-m');

        abort_unless(
            $dateMonth === $scheduleMonth,
            422,
            'The shift date must be within the schedule month.'
        );
    }

    // Workforce Statistics

    public function statistics(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');

        $monthDate = \Carbon\Carbon::createFromFormat(
            'Y-m-d',
            $month . '-01'
        );

        $startDate = $monthDate->copy()->startOfMonth()->toDateString();
        $endDate = $monthDate->copy()->endOfMonth()->toDateString();

        // Total employees

        $employeeCount = Employee::count();

        // Department distribution

        $departments = Department::withCount('employees')
            ->orderBy('department_name')
            ->get();

        $departmentColors = [
            '#176454',
            '#397B6A',
            '#5D9180',
            '#79A995',
            '#A4C3B5',
            '#D4E3DA',
            '#467D91',
            '#6699A8',
            '#8AB4BE',
            '#A5C7C5',
            '#B5A17B',
            '#D0BD9D',
        ];

        $departmentDistribution = $departments
            ->values()
            ->map(function ($department, $index) use ($employeeCount, $departmentColors) {
                $employeeTotal = (int) $department->employees_count;

                $percentage = $employeeCount > 0
                    ? ($employeeTotal / $employeeCount) * 100
                    : 0;

                return [
                    'name' => $department->department_name,
                    'count' => $employeeTotal,
                    'percentage' => round($percentage, 1),
                    'color' => $departmentColors[$index % count($departmentColors)],
                ];
            });

        // Build the department pie chart gradient

        $gradientStops = [];
        $gradientPosition = 0;

        foreach ($departmentDistribution as $department) {
            if ($department['percentage'] <= 0) {
                continue;
            }

            $nextPosition = $gradientPosition + $department['percentage'];

            $gradientStops[] = $department['color']
                . ' '
                . $gradientPosition
                . '% '
                . $nextPosition
                . '%';

            $gradientPosition = $nextPosition;
        }

        $departmentGradient = count($gradientStops) > 0
            ? 'conic-gradient(' . implode(', ', $gradientStops) . ')'
            : 'conic-gradient(#E7F0EB 0% 100%)';

        $departmentCount = $departments->count();

        // Attendance statistics
        // Only published schedules are included.

        $dailyAttendance = DB::table('shiftassignments as sa')
            ->join('shifts as sh', 'sa.shift_id', '=', 'sh.shift_id')
            ->join('schedules as sc', 'sh.schedule_id', '=', 'sc.schedule_id')
            ->leftJoin('attendance as a', 'sa.assignment_id', '=', 'a.assignment_id')
            ->where('sc.status', 'Published')
            ->whereBetween('sh.shift_date', [$startDate, $endDate])
            ->selectRaw('
                sh.shift_date as attendance_date,
                COUNT(DISTINCT sa.employee_id) as scheduled,
                COUNT(DISTINCT CASE
                    WHEN a.attendance_id IS NOT NULL THEN sa.employee_id
                END) as present
            ')
            ->groupBy('sh.shift_date')
            ->orderBy('sh.shift_date')
            ->get();

        $scheduledEmployeeDays = (int) $dailyAttendance->sum('scheduled');
        $presentEmployeeDays = (int) $dailyAttendance->sum('present');

        $absentEmployeeDays = max(
            0,
            $scheduledEmployeeDays - $presentEmployeeDays
        );

        $averageAttendance = $scheduledEmployeeDays > 0
            ? round(($presentEmployeeDays / $scheduledEmployeeDays) * 100, 1)
            : 0;

        // Daily attendance chart data

        $attendanceTrends = $dailyAttendance->map(function ($day) {
            $scheduled = (int) $day->scheduled;
            $present = (int) $day->present;

            return [
                'date' => \Carbon\Carbon::parse($day->attendance_date)->format('Y-m-d'),
                'day' => \Carbon\Carbon::parse($day->attendance_date)->day,
                'scheduled' => $scheduled,
                'present' => $present,
                'attendance_rate' => $scheduled > 0
                    ? round(($present / $scheduled) * 100, 1)
                    : 0,
            ];
        });

        return view('admin.statistics', compact(
            'month',
            'monthDate',
            'employeeCount',
            'averageAttendance',
            'presentEmployeeDays',
            'absentEmployeeDays',
            'scheduledEmployeeDays',
            'attendanceTrends',
            'departments',
            'departmentCount',
            'departmentDistribution',
            'departmentGradient'
        ));
    }
}
