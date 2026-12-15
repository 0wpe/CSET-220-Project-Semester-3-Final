<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PayrollController as RegularPayrollController;
use App\Models\Employee;
use App\Models\Payroll;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollApiController extends Controller
{
    /**
     * Retrieve payroll records.
     *
     * GET /api/admin/payroll
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'employee_id' => 'nullable|integer',
            'is_processed' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Payroll::with([
            'employee.user',
            'employee.department',
        ]);

        // Filter by payroll month.
        if (!empty($validated['month'])) {
            $month = Carbon::createFromFormat(
                'Y-m',
                $validated['month']
            );

            $query->whereBetween('payroll_month', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ]);
        }

        // Filter by employee.
        if (isset($validated['employee_id'])) {
            $query->where(
                'employee_id',
                $validated['employee_id']
            );
        }

        // Filter processed or unprocessed payroll.
        if (isset($validated['is_processed'])) {
            $query->where(
                'is_processed',
                $validated['is_processed']
            );
        }

        $payrolls = $query
            ->orderBy('payroll_month', 'desc')
            ->orderBy('employee_id')
            ->paginate($validated['per_page'] ?? 15);

        return response()->json([
            'message' => 'Payroll records retrieved successfully.',
            'data' => $payrolls,
        ]);
    }

    /**
     * Retrieve one payroll record.
     *
     * GET /api/admin/payroll/{id}
     */
    public function show($id)
    {
        $payroll = Payroll::with([
            'employee.user',
            'employee.department',
        ])->findOrFail($id);

        return response()->json([
            'message' => 'Payroll record retrieved successfully.',
            'data' => $payroll,
        ]);
    }

    /**
     * Generate monthly payroll drafts for all employees.
     *
     * POST /api/admin/payroll/create-monthly
     */
    public function createMonthlyPayslips(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|date_format:Y-m',
        ]);

        $month = Carbon::createFromFormat(
            'Y-m',
            $validated['month']
        )->startOfMonth()->toDateString();

        if (Carbon::parse($month)->greaterThan(now()->startOfMonth())) {
            return response()->json([
                'message' => 'Payroll can only be generated for the current month or earlier months.',
            ], 422);
        }

        $payrollController = app(RegularPayrollController::class);

        $generated = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $payrollController,
            $month,
            &$generated,
            &$skipped
        ) {
            $employees = Employee::all();

            foreach ($employees as $employee) {
                $result = $payrollController->generateEmployeePayroll(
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

        return response()->json([
            'message' => 'Monthly payroll generated successfully.',
            'month' => Carbon::parse($month)->format('Y-m'),
            'generated_or_updated' => $generated,
            'skipped_processed' => $skipped,
            'total_employees' => $generated + $skipped,
        ], 201);
    }

    /**
     * Process an individual payroll record.
     *
     * PATCH /api/admin/payroll/{id}/process
     */
    public function processPayroll($id)
    {
        $payroll = DB::transaction(function () use ($id) {

            $payroll = Payroll::where('payroll_id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payroll->is_processed) {
                abort(422, 'This payroll has already been processed.');
            }

            $payroll->is_processed = true;
            $payroll->save();

            return $payroll;
        });

        $payroll->load([
            'employee.user',
            'employee.department',
        ]);

        return response()->json([
            'message' => 'Payroll processed successfully.',
            'data' => $payroll,
        ]);
    }

    /**
     * Retrieve payroll statistics for a selected month.
     *
     * GET /api/admin/payroll-summary
     */
    public function payrollSummary(Request $request)
    {
        $validated = $request->validate([
            'month' => 'nullable|date_format:Y-m',
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');

        $monthDate = Carbon::createFromFormat('Y-m', $month);

        $query = Payroll::whereBetween('payroll_month', [
            $monthDate->copy()->startOfMonth()->toDateString(),
            $monthDate->copy()->endOfMonth()->toDateString(),
        ]);

        $summary = (clone $query)
            ->selectRaw('
                COUNT(*) as total_records,
                SUM(CASE WHEN is_processed = 1 THEN 1 ELSE 0 END) as processed_records,
                SUM(CASE WHEN is_processed = 0 THEN 1 ELSE 0 END) as draft_records,
                COALESCE(SUM(regular_hours), 0) as regular_hours,
                COALESCE(SUM(overtime_hours), 0) as overtime_hours,
                COALESCE(SUM(gross_pay), 0) as gross_pay,
                COALESCE(SUM(deductions), 0) as deductions,
                COALESCE(SUM(net_pay), 0) as net_pay
            ')
            ->first();

        return response()->json([
            'message' => 'Payroll summary retrieved successfully.',
            'month' => $month,
            'data' => [
                'total_records' => (int) $summary->total_records,
                'processed_records' => (int) $summary->processed_records,
                'draft_records' => (int) $summary->draft_records,
                'regular_hours' => round((float) $summary->regular_hours, 2),
                'overtime_hours' => round((float) $summary->overtime_hours, 2),
                'gross_pay' => round((float) $summary->gross_pay, 2),
                'deductions' => round((float) $summary->deductions, 2),
                'net_pay' => round((float) $summary->net_pay, 2),
            ],
        ]);
    }
}
