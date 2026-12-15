<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class PayrollController extends Controller
{
    // Calculate payable hours for an attendance record
    public function calculateHours($clockIn, $clockOut, $breakMinutes = 0, $breakSeconds = 0)
    {
        if (!$clockIn || !$clockOut) {
            return 0;
        }

        $start = Carbon::parse($clockIn);
        $end = Carbon::parse($clockOut);

        $secondsWorked = max(0, $end->timestamp - $start->timestamp);

        // Prefer the precise seconds value when it exists. Older records
        // can fall back to break_minutes.
        $totalBreakSeconds = (int) $breakSeconds > 0
            ? (int) $breakSeconds
            : ((int) $breakMinutes * 60);

        $workedSeconds = max(0, $secondsWorked - $totalBreakSeconds);

        return $workedSeconds / 3600;
    }

    // Retrieve complete workweeks overlapping the payroll month
    public function getAttendanceForPayroll($employeeId, $month)
    {
        $monthStart = Carbon::parse($month)->startOfMonth();
        $monthEnd = Carbon::parse($month)->endOfMonth();

        $weekStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        return Attendance::where('employee_id', $employeeId)
            ->whereBetween('clock_in', [
                $weekStart->startOfDay(),
                $weekEnd->endOfDay()
            ])
            ->whereNotNull('clock_out')
            ->orderBy('clock_in')
            ->get();
    }

    // Calculate regular and overtime hours for a payroll month
    public function calculateMonthlyHours($attendanceRecords, $month)
    {
        $monthStart = Carbon::parse($month)->startOfMonth();
        $monthEnd = Carbon::parse($month)->endOfMonth();

        $weeklyHours = [];

        foreach ($attendanceRecords as $record) {
            $weekStart = Carbon::parse($record->clock_in)
                ->startOfWeek(Carbon::MONDAY)
                ->toDateString();

            $hours = $this->calculateHours(
                $record->clock_in,
                $record->clock_out,
                $record->break_minutes ?? 0,
                $record->break_seconds ?? 0
            );

            if (!isset($weeklyHours[$weekStart])) {
                $weeklyHours[$weekStart] = [
                    'total' => 0,
                    'regular' => 0,
                    'overtime' => 0,
                ];
            }

            $previousHours = $weeklyHours[$weekStart]['total'];

            // Only hours above 40 in a workweek count as overtime
            $overtime = max(0, $previousHours + $hours - 40)
                - max(0, $previousHours - 40);

            $regular = $hours - $overtime;

            $weeklyHours[$weekStart]['total'] += $hours;

            $recordDate = Carbon::parse($record->clock_in);

            // Only include hours worked during the selected month
            if ($recordDate->between($monthStart, $monthEnd)) {
                $weeklyHours[$weekStart]['regular'] += $regular;
                $weeklyHours[$weekStart]['overtime'] += $overtime;
            }
        }

        $regularHours = 0;
        $overtimeHours = 0;

        foreach ($weeklyHours as $week) {
            $regularHours += $week['regular'];
            $overtimeHours += $week['overtime'];
        }

        return [
            'regular_hours' => round($regularHours, 2),
            'overtime_hours' => round($overtimeHours, 2),
        ];
    }

    // Calculate an employee's monthly pay
    public function calculateEmployeePay($employeeId, $month)
    {
        $employee = Employee::with('user')->findOrFail($employeeId);

        $regularHours = 0;
        $overtimeHours = 0;
        $regularPay = 0;
        $overtimePay = 0;

        // Attendance is tracked for every employee, regardless of pay type.
        $attendance = $this->getAttendanceForPayroll(
            $employeeId,
            $month
        );

        $hours = $this->calculateMonthlyHours($attendance, $month);

        $regularHours = $hours['regular_hours'];
        $overtimeHours = $hours['overtime_hours'];

        if ($employee->pay_type === 'Hourly') {
            if ($employee->hourly_rate === null) {
                abort(422, 'Employee hourly rate is missing.');
            }

            $regularPay = $regularHours * $employee->hourly_rate;

            $overtimePay = $overtimeHours
                * $employee->hourly_rate
                * 1.5;

            $grossPay = $regularPay + $overtimePay;
        } else {
            if ($employee->base_salary === null) {
                abort(422, 'Employee base salary is missing.');
            }

            // Salaried employees' hours are recorded for reporting only.
            // Their monthly pay remains fixed and is not affected by hours.
            $grossPay = $employee->base_salary / 12;
        }

        // Match the 5% deduction PayrollService applies when payroll is generated.
        $deductions = round($grossPay * 0.05, 2);

        $netPay = $grossPay - $deductions;

        return [
            'employee_id' => $employee->employee_id,
            'employee_name' => $employee->user->first_name . ' ' . $employee->user->last_name,
            'pay_type' => $employee->pay_type,
            'payroll_month' => Carbon::parse($month)->startOfMonth()->toDateString(),
            'regular_hours' => round($regularHours, 2),
            'overtime_hours' => round($overtimeHours, 2),
            'regular_pay' => round($regularPay, 2),
            'overtime_pay' => round($overtimePay, 2),
            'gross_pay' => round($grossPay, 2),
            'deductions' => round($deductions, 2),
            'net_pay' => round($netPay, 2),
        ];
    }

    // Generate an employee's payroll as an unprocessed draft
    public function generateEmployeePayroll($employeeId, $month)
    {
        $pay = $this->calculateEmployeePay($employeeId, $month);

        $payroll = Payroll::where('employee_id', $pay['employee_id'])
            ->whereDate('payroll_month', $pay['payroll_month'])
            ->first();

        // Never recalculate or overwrite processed payroll
        if ($payroll && $payroll->is_processed) {
            return [
                'payroll' => $payroll,
                'created' => false,
                'message' => 'This employee’s payroll has already been processed.',
            ];
        }

        if (!$payroll) {
            $payroll = new Payroll();

            $payroll->employee_id = $pay['employee_id'];
            $payroll->payroll_month = $pay['payroll_month'];
        }

        $payroll->total_salary = $pay['gross_pay'];
        $payroll->regular_hours = $pay['regular_hours'];
        $payroll->overtime_hours = $pay['overtime_hours'];
        $payroll->gross_pay = $pay['gross_pay'];
        $payroll->deductions = $pay['deductions'];
        $payroll->net_pay = $pay['net_pay'];
        $payroll->is_processed = false;

        $payroll->save();

        return [
            'payroll' => $payroll,
            'created' => true,
            'message' => 'Payroll draft generated successfully.',
        ];
    }

    // Generate draft payroll for all employees for a selected month
    public function generateMonthlyPayroll($month)
    {
        $month = Carbon::parse($month)->startOfMonth()->toDateString();

        if (Carbon::parse($month)->greaterThan(now()->startOfMonth())) {
            return redirect()
                ->route('admin.payroll', ['month' => Carbon::parse($month)->format('Y-m')])
                ->with('error', 'Payroll can only be generated for the current month or earlier months.');
        }

        $employees = Employee::all();

        $generated = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $employees,
            $month,
            &$generated,
            &$skipped
        ) {
            foreach ($employees as $employee) {
                $result = $this->generateEmployeePayroll(
                    $employee->employee_id,
                    $month
                );

                if ($result['created']) {
                    $generated++;
                } else {
                    $skipped++;
                }
            }
        });

        return redirect()
            ->route('admin.payroll', [
                'month' => Carbon::parse($month)->format('Y-m')
            ])
            ->with(
                'success',
                "{$generated} payroll records generated or updated. {$skipped} already-processed records skipped."
            );
    }

    // Process an existing employee payroll draft
    public function processEmployeePayroll($employeeId, $month)
    {
        $month = Carbon::parse($month)->startOfMonth()->toDateString();

        $payroll = DB::transaction(function () use ($employeeId, $month) {
            $payroll = Payroll::where('employee_id', $employeeId)
                ->whereDate('payroll_month', $month)
                ->lockForUpdate()
                ->first();

            if (!$payroll) {
                abort(404, 'No payroll draft exists for this employee and month. Generate payroll first.');
            }

            if ($payroll->is_processed) {
                abort(422, 'This payroll has already been processed.');
            }

            $payroll->is_processed = true;
            $payroll->save();

            return $payroll;
        });

        return response()->json([
            'message' => 'Payroll processed successfully.',
            'payroll' => $payroll,
        ]);
    }

    // Process all unprocessed payroll drafts for a selected month
    public function processMonthlyPayroll($month)
    {
        $month = Carbon::parse($month)->startOfMonth()->toDateString();

        $processed = 0;

        DB::transaction(function () use ($month, &$processed) {
            $payrolls = Payroll::whereDate('payroll_month', $month)
                ->where('is_processed', false)
                ->lockForUpdate()
                ->get();

            foreach ($payrolls as $payroll) {
                $payroll->is_processed = true;
                $payroll->save();

                $processed++;
            }
        });

        return redirect()
            ->route('admin.payroll', [
                'month' => Carbon::parse($month)->format('Y-m')
            ])
            ->with(
                'success',
                "{$processed} payroll records processed successfully."
            );
    }

    // Retrieve an employee's processed payslips
    public function employeePayslips($employeeId)
    {
        return Payroll::where('employee_id', $employeeId)
            ->where('is_processed', true)
            ->orderBy('payroll_month', 'desc')
            ->get();
    }

    // Download an employee's own processed payslip as a PDF
    public function downloadPayslip($payrollId)
    {
        $employee = Employee::with('user')
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $payroll = Payroll::where('payroll_id', $payrollId)
            ->where('employee_id', $employee->employee_id)
            ->where('is_processed', true)
            ->firstOrFail();

        $pdf = Pdf::loadView('employee.payslip-pdf', compact(
            'employee',
            'payroll'
        ))->setPaper('a4', 'portrait');

        $month = Carbon::parse($payroll->payroll_month)->format('Y-m');

        return $pdf->download("payslip-{$month}.pdf");
    }

    // Download a selected employee's processed payslip as a PDF for the admin
    public function adminDownloadPayslip($payrollId)
    {
        $payroll = Payroll::with('employee.user')
            ->where('is_processed', true)
            ->findOrFail($payrollId);

        $employee = $payroll->employee;

        if (!$employee || !$employee->user) {
            abort(404);
        }

        // Reuse the exact same PDF design as the Employee side
        $pdf = Pdf::loadView('employee.payslip-pdf', compact(
            'employee',
            'payroll'
        ))->setPaper('a4', 'portrait');

        $month = Carbon::parse($payroll->payroll_month)->format('Y-m');

        // Download the PDF directly
        return $pdf->download(
            "payslip-{$employee->employee_id}-{$month}.pdf"
        );
    }
}
