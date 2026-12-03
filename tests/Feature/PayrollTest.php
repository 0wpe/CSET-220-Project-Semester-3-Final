<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use App\Services\PayrollService;
use Carbon\Carbon;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:refresh');
    }

    public function test_payroll_service_calculates_hourly_employee_payroll(): void
    {
        $admin = $this->createTestAdmin();
        $department = $this->createTestDepartment($admin);
        $employee = $this->createTestEmployee($department, 'John Doe', 'john'.time().'@example.com');

        $month = Carbon::create(2026, 12, 1);
        $monthStart = $month->copy()->startOfMonth();

        // 9 AM to 6 PM = 9 hours, minus 60 minutes break = 8 hours regular work
        $attendance = Attendance::create([
            'employee_id' => $employee->employee_id,
            'assignment_id' => 1,
            'clock_in' => $monthStart->copy()->addHours(9),
            'clock_out' => $monthStart->copy()->addHours(18),
            'break_minutes' => 60,
            'break_seconds' => 0,
        ]);

        $payrollService = new PayrollService;
        $payroll = $payrollService->calculatePayroll($employee, $month);

        $this->assertNotNull($payroll);
        // Debug output
        if ($payroll->regular_hours !== 8.0) {
            $reloadedAttendance = Attendance::find($attendance->attendance_id);
            $this->fail("Expected 8.0 hours but got {$payroll->regular_hours}. Clock in: {$reloadedAttendance->clock_in}, Clock out: {$reloadedAttendance->clock_out}");
        }
        $this->assertEquals(8.0, $payroll->regular_hours);
        $this->assertEquals(0.0, $payroll->overtime_hours);
        $this->assertEquals(120.00, $payroll->gross_pay);
    }

    public function test_payroll_service_prevents_duplicate_payslips(): void
    {
        $admin = $this->createTestAdmin();
        $department = $this->createTestDepartment($admin);
        $employee = $this->createTestEmployee($department, 'Jane Smith', 'jane'.time().'@example.com');

        $month = Carbon::create(2026, 12, 1);

        $payrollService = new PayrollService;
        $payroll1 = $payrollService->calculatePayroll($employee, $month);
        $payroll2 = $payrollService->calculatePayroll($employee, $month);

        $this->assertNotNull($payroll1);
        $this->assertNull($payroll2);
    }

    public function test_payroll_service_calculates_overtime_hours(): void
    {
        $admin = $this->createTestAdmin();
        $department = $this->createTestDepartment($admin);
        $employee = $this->createTestEmployee($department, 'Bob Wilson', 'bob'.time().'@example.com');

        $month = Carbon::create(2026, 12, 1);
        $monthStart = $month->copy()->startOfMonth();

        // 9 AM to 8 PM = 11 hours, minus 60 minutes break = 10 hours total (8 regular + 2 overtime)
        Attendance::create([
            'employee_id' => $employee->employee_id,
            'assignment_id' => 1,
            'clock_in' => $monthStart->copy()->addHours(9),
            'clock_out' => $monthStart->copy()->addHours(20),
            'break_minutes' => 60,
            'break_seconds' => 0,
        ]);

        $payrollService = new PayrollService;
        $payroll = $payrollService->calculatePayroll($employee, $month);

        $this->assertNotNull($payroll);
        $this->assertEquals(8.0, $payroll->regular_hours);
        $this->assertEquals(2.0, $payroll->overtime_hours);
    }

    public function test_admin_can_create_monthly_payslips(): void
    {
        $admin = $this->createTestAdmin();
        $token = $admin->createToken('test-token')->plainTextToken;

        $department = $this->createTestDepartment($admin);
        $this->createTestEmployee($department, 'Alice Johnson', 'alice'.time().'@example.com');

        $response = $this->withToken($token)->postJson('/api/admin/payroll/create-monthly', [
            'month' => '2026-12',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'results' => ['created', 'skipped', 'failed'],
        ]);
    }

    public function test_admin_can_mark_payroll_as_processed(): void
    {
        $admin = $this->createTestAdmin();
        $token = $admin->createToken('test-token')->plainTextToken;

        $department = $this->createTestDepartment($admin);
        $employee = $this->createTestEmployee($department, 'Tom Brown', 'tom'.time().'@example.com');

        $payroll = Payroll::create([
            'employee_id' => $employee->employee_id,
            'payroll_month' => Carbon::create(2026, 12, 1),
            'total_salary' => 3000,
            'regular_hours' => 160,
            'overtime_hours' => 0,
            'gross_pay' => 2400,
            'deductions' => 120,
            'net_pay' => 2280,
            'is_processed' => false,
        ]);

        $response = $this->withToken($token)->patchJson("/api/admin/payroll/{$payroll->payroll_id}/process");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'message',
            'payroll',
        ]);
        $this->assertTrue($payroll->fresh()->is_processed);
    }

    public function test_admin_can_view_payroll_summary(): void
    {
        $admin = $this->createTestAdmin();
        $token = $admin->createToken('test-token')->plainTextToken;

        $department = $this->createTestDepartment($admin);
        $employee = $this->createTestEmployee($department, 'Sarah Davis', 'sarah'.time().'@example.com');

        $month = Carbon::create(2026, 12, 1);

        Payroll::create([
            'employee_id' => $employee->employee_id,
            'payroll_month' => $month,
            'total_salary' => 3500,
            'regular_hours' => 160,
            'overtime_hours' => 10,
            'gross_pay' => 3360,
            'deductions' => 168,
            'net_pay' => 3192,
            'is_processed' => true,
        ]);

        $response = $this->withToken($token)->get('/api/admin/payroll-summary?month=2026-12');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'summary' => [
                'total_payrolls',
                'total_gross_pay',
                'total_deductions',
                'total_net_pay',
                'processed_count',
                'pending_count',
            ],
        ]);
    }

    public function test_non_admin_cannot_create_payslips(): void
    {
        $admin = $this->createTestAdmin();
        $department = $this->createTestDepartment($admin);
        $employeeUser = $this->createTestEmployee($department, 'Employee User', 'employee'.time().'@example.com')->user;

        $token = $employeeUser->createToken('test-token')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/admin/payroll/create-monthly', [
            'month' => '2026-12',
        ]);

        $response->assertStatus(403);
    }

    private function createTestUser(array $attributes = []): User
    {
        static $counter = 0;
        $counter++;

        $defaults = [
            'name' => 'Test User '.$counter,
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test'.$counter.'@example.com',
            'password' => 'password',
            'role' => 'Employee',
        ];

        return User::create(array_merge($defaults, $attributes));
    }

    private function createTestAdmin(): User
    {
        static $counter = 0;
        $counter++;

        $user = User::create([
            'name' => 'Admin User '.$counter,
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin'.$counter.'@example.com',
            'password' => 'password',
            'role' => 'Admin',
        ]);

        Admin::create([
            'user_id' => $user->id,
        ]);

        return $user;
    }

    private function createTestDepartment(User $manager): Department
    {
        return Department::create([
            'department_name' => 'Test Department '.time(),
            'manager_id' => $manager->id,
        ]);
    }

    private function createTestEmployee(Department $department, string $name, string $email): Employee
    {
        $nameParts = explode(' ', $name);
        $user = User::create([
            'name' => $name,
            'first_name' => $nameParts[0],
            'last_name' => $nameParts[1] ?? 'User',
            'email' => $email,
            'password' => 'password',
            'role' => 'Employee',
        ]);

        return Employee::create([
            'user_id' => $user->id,
            'department_id' => $department->department_id,
            'designation' => 'Developer',
            'base_salary' => 2500,
            'hourly_rate' => 15.00,
            'pay_type' => 'Hourly',
        ]);
    }
}
