# Payroll System Implementation - UC-06

This documentation outlines the implementation of **UC-06: Payslip is Created and Payroll Processed** for the admin payroll system.

## Overview

The payroll system allows admins to:
1. Create monthly payslips for all employees based on attendance and shift data
2. Mark payroll as processed after distribution
3. View payroll summaries and details

## Implementation Components

### 1. Database Migration: Payroll Table

**File**: `database/migrations/2026_12_02_130200_create_payroll_table.php`

Creates the `payroll` table with the following columns:
- `payroll_id` - Primary key
- `employee_id` - Foreign key to employees
- `payroll_month` - Month for which payroll is calculated
- `total_salary` - Base salary
- `regular_hours` - Hours worked within normal hours (max 8/day)
- `overtime_hours` - Hours worked beyond 8 hours/day
- `gross_pay` - Regular pay + Overtime pay
- `deductions` - Tax and other deductions (5% default)
- `net_pay` - Gross pay - Deductions
- `is_processed` - Boolean flag for admin processing

**Key Constraint**: Unique index on `(employee_id, payroll_month)` prevents duplicate payslips for the same employee and month (Exception Flow 1).

### 2. PayrollService Class

**File**: `app/Services/PayrollService.php`

Core business logic for payroll operations:

#### `calculatePayroll(Employee $employee, Carbon $month): ?Payroll`
- Retrieves all attendance records within the month
- Prevents duplicates by returning `null` if payslip exists
- Calculates work hours:
  - Subtracts break time from total duration
  - Regular hours: Up to 8/day
  - Overtime hours: Anything beyond 8/day at 1.5x rate
- Handles both Hourly and Salaried employees
- Calculates gross and net pay with standard 5% deduction
- Returns `null` if payslip already exists (Exception Flow 1)

#### `processMonthlyPayroll(Carbon $month): array`
- Processes payroll for all employees in a given month
- Returns results array with counts: `created`, `skipped`, `failed`
- Used for bulk month-end processing

#### `markAsProcessed(Payroll $payroll): bool`
- Updates `is_processed` flag to `true`
- Used by admin to mark payroll as distributed (Main Flow Step 4)

#### `getPayrollSummary(Carbon $month): array`
- Returns aggregated payroll data for a month:
  - Total payrolls created
  - Total gross/net pay and deductions
  - Count of processed vs. pending payrolls

### 3. AdminApiController Endpoints

**File**: `app/Http/Controllers/Api/AdminApiController.php`

#### `POST /api/admin/payroll/create-monthly`
- **Input**: `{ "month": "2026-12" }`
- **Action**: Creates payslips for all employees in that month
- **Response**: 
  ```json
  {
    "message": "Monthly payslips created successfully.",
    "results": {
      "created": 15,
      "skipped": 0,
      "failed": 0
    }
  }
  ```
- **Authorization**: Admin only (via role middleware)

#### `PATCH /api/admin/payroll/{id}/process`
- **Action**: Marks a specific payroll as processed
- **Response**: Returns updated payroll with `is_processed: true`
- **Authorization**: Admin only
- **Fulfills**: Main Flow Step 4

#### `GET /api/admin/payroll-summary`
- **Input**: `{ "month": "2026-12" }`
- **Response**:
  ```json
  {
    "summary": {
      "total_payrolls": 50,
      "total_gross_pay": 125000.50,
      "total_deductions": 6250.25,
      "total_net_pay": 118750.25,
      "processed_count": 30,
      "pending_count": 20
    }
  }
  ```
- **Use**: Dashboard/reporting

#### Existing Endpoints
- `GET /api/admin/payroll` - List payroll records (optional filters by employee/month)
- `GET /api/admin/payroll/{id}` - View single payroll detail

### 4. API Routes

**File**: `routes/api.php`

```php
// Admin payroll endpoints
Route::post('/payroll/create-monthly', [AdminApiController::class, 'createMonthlyPayslips']);
Route::patch('/payroll/{id}/process', [AdminApiController::class, 'processPayroll']);
Route::get('/payroll-summary', [AdminApiController::class, 'payrollSummary']);
```

All routes require authentication and admin role.

### 5. User Model Update

**File**: `app/Models/User.php`

Added `'name'` to fillable array to support required `name` column in users table.

```php
protected $fillable = [
    'name',  // Added for schema compatibility
    'first_name',
    'last_name',
    // ... other fields
];
```

## Use Case Mapping

### Main Success Scenario (Basic Flow)

1. **Month completion** ✓
   - Admin initiates payroll processing for a month
   
2. **Calculate salary** ✓
   - `PayrollService::calculatePayroll()` processes:
     - Attendance records within the month (Precondition)
     - Shift assignments and hours worked
     - Regular vs. overtime hours
     - Gross and net pay calculation
   
3. **Save as payslip** ✓
   - Payroll record created in database with all calculations
   - Stored with `is_processed = false` initially
   
4. **Mark as processed** ✓
   - Admin calls `PATCH /api/admin/payroll/{id}/process`
   - Updates `is_processed = true` (Postcondition)
   - Indicates paycheck distributed to employee

### Exception Flows

1. **Prevent duplicate payslips** ✓
   - Unique constraint on `(employee_id, payroll_month)`
   - `calculatePayroll()` returns `null` if exists
   
2. **Admin-only processing** ✓
   - `role:Admin` middleware on all endpoints
   - Automatically enforced by route middleware
   
3. **Month-only calculations** ✓
   - Attendance filter: `whereBetween('clock_in', [month_start, month_end])`
   - Payroll month validated against system month

## Preconditions & Postconditions

**Preconditions** (checked before payroll calculation):
- Work month is completed
- Employees have finished shifts
- Attendance records exist in database

**Postconditions** (after payroll processing):
- Employees receive payslip record
- Payroll marked as processed
- Status stored in database

## Testing

**File**: `tests/Feature/PayrollTest.php`

Comprehensive test suite covering:
- Hourly employee payroll calculation (8-hour day)
- Overtime calculation (> 8 hours)
- Duplicate payslip prevention
- Monthly payroll batch processing
- Admin marking payroll as processed
- Payroll summary retrieval
- Authorization checks (non-admin rejection)

**Run tests**:
```bash
php artisan test tests/Feature/PayrollTest.php --compact
```

## Deductions Model

Currently implements simple 5% deduction:
```php
private function calculateDeductions(Employee $employee, float $grossPay): float
{
    return round($grossPay * 0.05, 2);  // 5% standard deduction
}
```

**Future enhancements**:
- Income tax calculation
- Insurance deductions
- Pension contributions
- Custom deduction rules per employee

## PDF Export (Future)

Main Flow Step 3 mentions "saved outside the database as a PDF document". This can be implemented using:
- Laravel package: `barryvdh/laravel-dompdf`
- Generate PDF from payroll model
- Download or email to employee

```php
// Example implementation
PDF::loadView('payroll.slip', ['payroll' => $payroll])->download();
```

## Edge Cases Handled

1. **No attendance data**: Payroll created with 0 hours and $0 pay
2. **Partial day**: Break time subtracted accurately (minutes + seconds)
3. **Salaried vs. Hourly**: Different calculation logic per pay_type
4. **Month boundaries**: Only includes attendance within month range
5. **Duplicate requests**: Silently returns `null` or error response

## Security & Validation

- **Role-based access control**: Only admins can create/modify payroll
- **Input validation**: Month format validated as `Y-m`
- **Data integrity**: Unique constraint prevents inconsistent state
- **Foreign key constraints**: Cascade delete on employee removal

## Performance Considerations

- **Indexing**: `payroll_month` and `is_processed` indexed for queries
- **Bulk operations**: `processMonthlyPayroll()` processes all employees efficiently
- **Lazy loading**: Relations use `with()` to prevent N+1 queries
- **Aggregation**: `getPayrollSummary()` uses database aggregation functions

## API Response Format

All endpoints return standardized JSON responses:

**Success**:
```json
{
  "message": "Description of action",
  "data": { /* endpoint-specific data */ }
}
```

**Error**:
```json
{
  "message": "Error description",
  "errors": { /* validation errors if applicable */ }
}
```

HTTP Status Codes:
- `200` - Success
- `201` - Created
- `400` - Validation error
- `403` - Unauthorized (non-admin)
- `404` - Not found
- `422` - Unprocessable entity

## Implementation Status

- ✅ Payroll table created
- ✅ PayrollService implemented
- ✅ API endpoints implemented
- ✅ Routes configured
- ✅ Authorization middleware
- ✅ Comprehensive tests
- ✅ User model updated
- ⏳ PDF export (future)
- ⏳ Email notifications (future)
- ⏳ Payroll history/audit trail (future)

## Running the Application

```bash
# Run migrations
php artisan migrate

# Start development server
php artisan serve

# Run tests
php artisan test tests/Feature/PayrollTest.php --compact
```

## API Examples

### Create Monthly Payslips
```bash
curl -X POST http://localhost:8000/api/admin/payroll/create-monthly \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"month": "2026-12"}'
```

### Mark Payroll as Processed
```bash
curl -X PATCH http://localhost:8000/api/admin/payroll/1/process \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

### View Payroll Summary
```bash
curl -X GET "http://localhost:8000/api/admin/payroll-summary?month=2026-12" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

---

## Questions & Support

For implementation details, see code comments in:
- `PayrollService.php` - Business logic
- `AdminApiController.php` - API endpoints
- `PayrollTest.php` - Test examples

