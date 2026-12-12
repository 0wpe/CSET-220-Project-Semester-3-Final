<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Payroll;
use Carbon\Carbon;

class PayrollService
{
    /**
     * Calculate payroll for a specific employee and month.
     */
    public function calculatePayroll(Employee $employee, Carbon $month): ?Payroll
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $existingPayroll = Payroll::where('employee_id', $employee->employee_id)
            ->whereYear('payroll_month', $month->year)
            ->whereMonth('payroll_month', $month->month)
            ->first();

        if ($existingPayroll) {
            return null;
        }

        $attendanceRecords = Attendance::where('employee_id', $employee->employee_id)
            ->whereBetween('clock_in', [$monthStart, $monthEnd])
            ->get();

        $regularHours = 0.0;
        $overtimeHours = 0.0;

        foreach ($attendanceRecords as $attendance) {
            if ($attendance->clock_in && $attendance->clock_out) {
                $clockIn = $attendance->clock_in instanceof Carbon ? $attendance->clock_in : Carbon::parse($attendance->clock_in);
                $clockOut = $attendance->clock_out instanceof Carbon ? $attendance->clock_out : Carbon::parse($attendance->clock_out);

                // Use absolute value to ensure positive duration
                $durationSeconds = max(
                    0,
                    $clockOut->timestamp - $clockIn->timestamp
                );

                // break_seconds is the precise total when available.
                // Older records fall back to break_minutes.
                $totalBreakSeconds = (int) ($attendance->break_seconds ?? 0);

                if ($totalBreakSeconds <= 0) {
                    $totalBreakSeconds = (int) ($attendance->break_minutes ?? 0) * 60;
                }

                $workHours = max(
                    0,
                    $durationSeconds - $totalBreakSeconds
                ) / 3600.0;

                if ($workHours > 8.0) {
                    $regularHours += 8.0;
                    $overtimeHours += ($workHours - 8.0);
                } else {
                    $regularHours += $workHours;
                }
            }
        }

        $regularPay = 0.0;
        $overtimePay = 0.0;

        if ($employee->pay_type === 'Hourly') {
            $regularPay = $regularHours * (float) $employee->hourly_rate;
            $overtimePay = $overtimeHours * ((float) $employee->hourly_rate * 1.5);
            $grossPay = $regularPay + $overtimePay;
        } else {
            // Salaried employees' hours are stored on the payslip for
            // visibility, but do not change their fixed monthly salary.
            $grossPay = (float) $employee->base_salary / 12.0;
        }
        $deductions = $this->calculateDeductions($employee, $grossPay);
        $netPay = $grossPay - $deductions;

        return Payroll::create([
            'employee_id' => $employee->employee_id,
            'payroll_month' => $monthStart,
            'total_salary' => (float) $employee->base_salary,
            'regular_hours' => round($regularHours, 2),
            'overtime_hours' => round($overtimeHours, 2),
            'gross_pay' => round($grossPay, 2),
            'deductions' => $deductions,
            'net_pay' => round($netPay, 2),
            'is_processed' => false,
        ]);
    }

    /**
     * Calculate deductions for an employee (can be extended with tax, insurance, etc.)
     */
    private function calculateDeductions(Employee $employee, float $grossPay): float
    {
        $deduction = 0;

        $deduction += $grossPay * 0.05;

        return round($deduction, 2);
    }

    /**
     * Process payroll for a specific month (create payslips for all employees).
     */
    public function processMonthlyPayroll(Carbon $month): array
    {
        $employees = Employee::all();
        $results = [
            'created' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        foreach ($employees as $employee) {
            try {
                $payroll = $this->calculatePayroll($employee, $month);

                if ($payroll) {
                    $results['created']++;
                } else {
                    $results['skipped']++;
                }
            } catch (\Exception $e) {
                $results['failed']++;
            }
        }

        return $results;
    }

    /**
     * Mark payroll as processed (admin action).
     */
    public function markAsProcessed(Payroll $payroll): bool
    {
        return $payroll->update(['is_processed' => true]);
    }

    /**
     * Get payroll summary for a specific month.
     */
    public function getPayrollSummary(Carbon $month): array
    {
        $payrolls = Payroll::whereYear('payroll_month', $month->year)
            ->whereMonth('payroll_month', $month->month)
            ->get();

        return [
            'total_payrolls' => $payrolls->count(),
            'total_gross_pay' => $payrolls->sum('gross_pay'),
            'total_deductions' => $payrolls->sum('deductions'),
            'total_net_pay' => $payrolls->sum('net_pay'),
            'processed_count' => $payrolls->where('is_processed', true)->count(),
            'pending_count' => $payrolls->where('is_processed', false)->count(),
        ];
    }
}
