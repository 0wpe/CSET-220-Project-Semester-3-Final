
@extends('layouts.app')

@section('title', 'Add / Edit Employee')

@section('content')
@include('partials.navbar-admin', ['activePage' => 'employees'])

<main>

<style>
    * {
        box-sizing: border-box;
    }

    .employee-editor {
        width: 100%;
        max-width: none;
        margin: 0;
        padding: 18px 24px 30px;
        font-family: 'Inter', Arial, sans-serif;
        color: var(--color-text);
    }

    .eyebrow {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .3px;
    }

    .employee-editor h1 {
        color: var(--color-text);
        font-size: 28px;
        margin: 8px 0;
        font-weight: 600;
    }

    .subtitle {
        color: var(--color-muted);
        font-size: 13px;
        margin-bottom: 8px;
    }

    .required-note {
        margin: 0 0 22px;
        color: var(--color-muted);
        font-size: 11px;
    }

    .mode-switch,
    .pay-switch {
        display: flex;
        background: var(--color-surface-alt);
        border-radius: 11px;
        padding: 2px;
        margin-bottom: 24px;
    }

    .mode-switch button,
    .pay-switch button {
        flex: 1;
        border: 1px solid transparent;
        background: transparent;
        border-radius: 10px;
        padding: 10px;
        font-size: 14px;
        font-weight: 600;
        color: var(--color-muted);
        cursor: pointer;
    }

    .mode-switch button.active,
    .pay-switch button.active {
        background: var(--color-primary);
        color: #FFFFFF;
    }

    .mode-switch button:first-child.active,
    .pay-switch button:first-child.active {
        background: var(--color-surface);
        color: var(--color-text);
        border-color: var(--color-border);
    }

    .form-section {
        margin-bottom: 24px;
    }

    .form-section h2 {
        color: var(--color-text);
        font-size: 17px;
        margin: 0 0 16px;
        font-weight: 600;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px 14px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
    }

    .field.full {
        grid-column: 1 / -1;
    }

    .field label {
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 500;
    }

    .field label.required::after {
        content: ' *';
        color: #C65B5B;
        font-weight: 700;
    }

    .field input,
    .field select {
        width: 100%;
        height: 49px;
        padding: 0 12px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
        outline: none;
    }

    .field input:focus,
    .field select:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 2px var(--color-shadow);
    }

    .field input::placeholder {
        color: var(--color-muted);
    }

    .field input[type="file"] {
        padding: 12px;
    }

    .field input[type="file"] {
        width: 100%;
        min-height: 44px;
        padding: 8px 10px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-text);
        font: 12px 'Inter', Arial, sans-serif;
    }

    .field input[type="file"]::file-selector-button {
        margin-right: 10px;
        padding: 8px 12px;
        border: 0;
        border-radius: 7px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font: 650 11px 'Inter', Arial, sans-serif;
        cursor: pointer;
    }

    .profile-picture-controls { display:flex; align-items:center; flex-wrap:wrap; gap:10px; }
    .remove-profile-picture-button { min-height:42px; padding:9px 14px; border:1px solid rgba(198,91,91,.35); border-radius:9px; background:rgba(198,91,91,.08); color:#C65B5B; font:650 12px 'Inter',Arial,sans-serif; cursor:pointer; }
    .remove-profile-picture-button:hover { background:rgba(198,91,91,.15); }

    .field select option {
        background: var(--color-surface);
        color: var(--color-text);
    }

    .save-button {
        width: 100%;
        height: 49px;
        border: none;
        border-radius: 12px;
        background: var(--color-primary);
        color: #FFFFFF;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }

    .save-button:hover {
        background: var(--color-primary-dark);
    }

    .button-group {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .delete-button {
        width: 100%;
        height: 49px;
        border: 1px solid #E5C7C7;
        border-radius: 12px;
        background: var(--color-surface);
        color: #C65B5B;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }

    .delete-button:hover {
        background: #FFF0F0;
    }

    @media (max-width: 480px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .field.full {
            grid-column: auto;
        }
    }

    @media (min-width: 768px) {
        .employee-editor {
            padding: 30px 32px 45px;
        }

        .employee-editor h1 {
            font-size: 32px;
        }

        .subtitle {
            font-size: 14px;
            margin-bottom: 28px;
        }

        .form-section {
            margin-bottom: 32px;
        }

        .form-section h2 {
            font-size: 19px;
        }

        .field label {
            font-size: 12px;
        }

        .field input,
        .field select {
            height: 52px;
            font-size: 14px;
        }

        .save-button,
        .delete-button {
            height: 52px;
        }

        .button-group {
            flex-direction: row;
        }

        .button-group button {
            flex: 1;
        }
    }

    @media (min-width: 1100px) {
        .employee-editor {
            padding: 38px 42px 30px;
        }

        .employee-form-content {
            max-width: 1050px;
            background: var(--color-surface);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid var(--color-border);
        }

        .form-grid {
            gap: 20px;
        }

        .form-section {
            margin-bottom: 36px;
        }

        .mode-switch {
            max-width: 420px;
        }

        .pay-switch {
            margin-bottom: 0;
        }
    }

    @media (min-width: 1500px) {
        .employee-editor {
            padding: 44px 55px 32px;
        }

        .employee-form-content {
            max-width: 1150px;
            padding: 36px;
        }
    }
</style>

<div class="employee-editor">

    <div class="eyebrow">EMPLOYEE PROFILES</div>

    <h1>Add / edit employee</h1>

    <p class="subtitle">
        Keep employee and pay details up to date.
    </p>

    <p class="required-note">
        Fields marked with <span style="color: #C65B5B; font-weight: 700;">*</span> are required.
    </p>

    <div class="mode-switch">
        <button type="button" id="addMode" onclick="setMode('add')">
            Add employee
        </button>

        <button type="button" id="editMode" onclick="setMode('edit')">
            Edit employee
        </button>
    </div>

    <div class="employee-form-content">

        <form method="POST" action="{{ url('/admin/employees') }}" id="employeeForm" enctype="multipart/form-data">
            @csrf

            @if(session('success'))
                <p style="color: var(--color-primary);">
                    {{ session('success') }}
                </p>
            @endif

            @if(session('temporaryPassword'))
                <p style="color: var(--color-primary);">
                    Temporary Password: {{ session('temporaryPassword') }}
                </p>
            @endif

            @if($errors->any())
                <div style="color: #C65B5B;">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="form-section">

                <h2>Personal information</h2>

                <div class="form-grid">

                    <div class="field full" id="employeeSelectField">
                        <label for="employee_id">Select employee</label>

                        <select id="employee_id" name="employee_id" onchange="loadEmployee()">
                            <option value="">Select an employee</option>

                            @foreach($employees as $employee)
                                <option
                                    value="{{ $employee->employee_id }}"
                                    data-first-name="{{ $employee->user->first_name ?? '' }}"
                                    data-last-name="{{ $employee->user->last_name ?? '' }}"
                                    data-email="{{ $employee->user->email ?? '' }}"
                                    data-phone="{{ $employee->user->phone_number ?? '' }}"
                                    data-location="{{ $employee->user->location ?? '' }}"
                                    data-hire-date="{{ $employee->user->hire_date?->format('Y-m-d') ?? '' }}"
                                    data-department="{{ $employee->department_id }}"
                                    data-designation="{{ $employee->designation }}"
                                    data-pay-type="{{ $employee->pay_type }}"
                                    data-salary="{{ $employee->base_salary }}"
                                    data-hourly="{{ $employee->hourly_rate }}"
                                    data-annual-leave="{{ $employee->annual_leave_allowance ?? 12 }}"
                                    data-has-profile-picture="{{ $employee->user->profile_picture_url ? '1' : '0' }}"
                                    @selected(isset($selectedEmployee) && $selectedEmployee->employee_id == $employee->employee_id)
                                >
                                    {{ $employee->user->first_name ?? '' }}
                                    {{ $employee->user->last_name ?? '' }}
                                    (ID: {{ $employee->employee_id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" id="firstNameField">
                        <label class="required" for="first_name">First name</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>

                    <div class="field" id="lastNameField">
                        <label class="required" for="last_name">Last name</label>
                        <input type="text" id="last_name" name="last_name" required>
                    </div>

                    <div class="field full">
                        <label class="required" for="email">Work email</label>
                        <input type="email" id="email" name="email" required autocomplete="off">
                    </div>

                    <div class="field">
                        <label for="phone_number">Phone number</label>
                        <input type="tel" id="phone_number" name="phone_number" placeholder="Enter phone number">
                    </div>

                    <div class="field">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" placeholder="City, State">
                    </div>

                    <div class="field">
                        <label for="hire_date">Hire date</label>
                        <input type="date" id="hire_date" name="hire_date">
                    </div>

                    <div class="field" id="passwordField" style="display: none;">
                        <label for="password">New password (optional)</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter new password"
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="field" id="passwordConfirmField" style="display: none;">
                        <label for="password_confirmation">Confirm password</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="Confirm new password"
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="field full" id="profilePictureField">
                        <label for="profile_picture">Employee profile picture</label>

                        <div class="profile-picture-controls">
                            <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/jpg,image/webp">
                            <input type="hidden" id="remove_profile_picture" name="remove_profile_picture" value="0">
                            <button type="button" class="remove-profile-picture-button" id="removeProfilePictureButton" onclick="removeSelectedEmployeePicture()" style="display:none;">Remove picture</button>
                        </div>

                        <small id="profilePictureStatus" style="color: var(--color-muted);">
                            You can upload a profile picture when creating the employee.
                        </small>

                    </div>
                </div>

            </section>

            <section class="form-section">

                <h2>Employment & pay</h2>

                <div class="form-grid">

                    <div class="field">
                        <label class="required" for="department">Department</label>

                        <select id="department" name="department_id" required>
                            <option value="">Select Department</option>

                            @foreach($departments as $department)
                                <option value="{{ $department->department_id }}">
                                    {{ $department->department_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label class="required" for="designation">Designation</label>
                        <input
                            type="text"
                            id="designation"
                            name="designation"
                            placeholder="Enter job title"
                            maxlength="255"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label class="required">Employment type</label>

                        <input type="hidden" name="pay_type" id="pay_type" value="Salaried">

                        <div class="pay-switch">
                            <button type="button" id="hourlyMode" onclick="setPayType('hourly')">
                                Hourly
                            </button>

                            <button type="button" id="salaryMode" class="active" onclick="setPayType('salary')">
                                Salaried
                            </button>
                        </div>
                    </div>

                    <div class="field full">
                        <label class="required" for="salary" id="salaryLabel">Annual salary (USD)</label>
                        <input
                            type="number"
                            id="salary"
                            name="base_salary"
                            placeholder="Enter salary"
                            min="0"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="annual_leave_allowance">Annual leave allowance (days)</label>
                        <input
                            type="number"
                            id="annual_leave_allowance"
                            name="annual_leave_allowance"
                            min="0"
                            max="999.99"
                            step="0.01"
                            value="12"
                        >
                    </div>

                </div>

            </section>

            <div class="button-group">

                <button type="submit" class="save-button">
                    Save employee
                </button>

                <button
                    type="button"
                    class="delete-button"
                    id="deleteEmployeeButton"
                    onclick="deleteEmployee()"
                    style="display: none;"
                >
                    Delete employee
                </button>

            </div>

        </form>

    </div>

</div>

</main>

<script>
    const employeeBaseUrl = "{{ url('/admin/employees') }}";

    let currentMode = 'add';

    function setMode(mode) {
        const isAdd = mode === 'add';
        const form = document.getElementById('employeeForm');
        const employeeDropdown = document.getElementById('employee_id');

        currentMode = mode;

        document.getElementById('addMode').classList.toggle('active', isAdd);
        document.getElementById('editMode').classList.toggle('active', !isAdd);
        document.getElementById('employeeSelectField').style.display = isAdd ? 'none' : 'flex';
        document.getElementById('firstNameField').style.display = 'flex';
        document.getElementById('lastNameField').style.display = 'flex';
        document.getElementById('first_name').disabled = false;
        document.getElementById('last_name').disabled = false;
        document.getElementById('passwordField').style.display = isAdd ? 'none' : 'flex';
        document.getElementById('passwordConfirmField').style.display = isAdd ? 'none' : 'flex';
        document.getElementById('profilePictureField').style.display = 'flex';
        document.getElementById('removeProfilePictureButton').style.display = 'none';
        document.getElementById('profile_picture').value = '';
        document.getElementById('remove_profile_picture').value = '0';
        document.getElementById('removeProfilePictureButton').style.display = 'none';
        document.getElementById('deleteEmployeeButton').style.display = isAdd ? 'none' : 'block';

        if (isAdd) {
            document.getElementById('profilePictureStatus').textContent =
                'You can upload a profile picture when creating the employee.';
            form.action = employeeBaseUrl;
            document.getElementById('methodOverride')?.remove();
            employeeDropdown.value = '';

            [
                'first_name', 'last_name', 'email', 'phone_number', 'location',
                'hire_date', 'designation', 'salary', 'department', 'password',
                'password_confirmation'
            ].forEach(function (id) {
                const field = document.getElementById(id);
                if (field) {
                    field.value = '';
                }
            });

            document.getElementById('annual_leave_allowance').value = '12';
            setPayType('salary');
            return;
        }

        if (employeeDropdown.value) {
            loadEmployee();
            return;
        }

        form.action = employeeBaseUrl;
        document.getElementById('methodOverride')?.remove();
        document.getElementById('deleteEmployeeButton').style.display = 'none';

        [
            'first_name', 'last_name', 'email', 'phone_number', 'location',
            'hire_date', 'department', 'designation', 'salary', 'password',
            'password_confirmation'
        ].forEach(function (id) {
            const field = document.getElementById(id);
            if (field) {
                field.value = '';
            }
        });

        document.getElementById('annual_leave_allowance').value = '12';
        document.getElementById('profilePictureStatus').textContent = 'Select an employee to manage their profile picture.';
        setPayType('salary');
    }

    function loadEmployee() {
        const dropdown = document.getElementById('employee_id');
        const selected = dropdown.options[dropdown.selectedIndex];
        const form = document.getElementById('employeeForm');

        if (!dropdown.value) {
            form.action = employeeBaseUrl;
            document.getElementById('methodOverride')?.remove();

            [
                'first_name', 'last_name', 'email', 'phone_number', 'location',
                'hire_date', 'department', 'designation', 'salary', 'password',
                'password_confirmation'
            ].forEach(function (id) {
                const field = document.getElementById(id);
                if (field) {
                    field.value = '';
                }
            });

            document.getElementById('annual_leave_allowance').value = '12';
            document.getElementById('profile_picture').value = '';
            document.getElementById('remove_profile_picture').value = '0';
            document.getElementById('removeProfilePictureButton').style.display = 'none';
            document.getElementById('profilePictureStatus').textContent = 'Select an employee to manage their profile picture.';
            document.getElementById('deleteEmployeeButton').style.display = 'none';
            return;
        }

        form.action = employeeBaseUrl + '/' + dropdown.value;

        if (!document.getElementById('methodOverride')) {
            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.id = 'methodOverride';
            methodInput.value = 'PUT';
            form.appendChild(methodInput);
        }

        document.getElementById('first_name').value = selected.dataset.firstName || '';
        document.getElementById('last_name').value = selected.dataset.lastName || '';
        document.getElementById('email').value = selected.dataset.email || '';
        document.getElementById('phone_number').value = selected.dataset.phone || '';
        document.getElementById('location').value = selected.dataset.location || '';
        document.getElementById('hire_date').value = selected.dataset.hireDate || '';
        document.getElementById('department').value = selected.dataset.department || '';
        document.getElementById('designation').value = selected.dataset.designation || '';
        document.getElementById('annual_leave_allowance').value = selected.dataset.annualLeave || '12';

        const payType = (selected.dataset.payType || '').toLowerCase();
        setPayType(payType === 'hourly' ? 'hourly' : 'salary');

        document.getElementById('salary').value = payType === 'hourly'
            ? selected.dataset.hourly || ''
            : selected.dataset.salary || '';

        document.getElementById('profile_picture').value = '';
        document.getElementById('remove_profile_picture').value = '0';

        const employeeHasProfilePicture = selected.dataset.hasProfilePicture === '1';
        document.getElementById('profilePictureStatus').textContent = employeeHasProfilePicture
            ? 'This employee currently has a profile picture. Upload a new image to replace it.'
            : 'This employee does not currently have a profile picture.';
        document.getElementById('removeProfilePictureButton').style.display = employeeHasProfilePicture ? 'inline-flex' : 'none';
        document.getElementById('deleteEmployeeButton').style.display = 'block';
    }

    function removeSelectedEmployeePicture() {
        if (!confirm("Remove this employee's profile picture?")) return;
        document.getElementById('remove_profile_picture').value = '1';
        document.getElementById('profile_picture').value = '';
        document.getElementById('profilePictureStatus').textContent = 'The profile picture will be removed when you save changes.';
    }

    function setPayType(type) {
        document.getElementById('hourlyMode').classList.toggle(
            'active',
            type === 'hourly'
        );

        document.getElementById('salaryMode').classList.toggle(
            'active',
            type === 'salary'
        );

        document.getElementById('salaryLabel').textContent =
            type === 'hourly'
                ? 'Hourly rate (USD)'
                : 'Annual salary (USD)';

        document.getElementById('pay_type').value =
            type === 'hourly' ? 'Hourly' : 'Salaried';

        document.getElementById('salary').name =
            type === 'hourly' ? 'hourly_rate' : 'base_salary';

        document.getElementById('salary').required = true;
    }

    function deleteEmployee() {
        const employeeId = document.getElementById('employee_id').value;

        if (!employeeId) {
            alert('Please select an employee first.');
            return;
        }

        if (!confirm('Are you sure you want to permanently delete this employee? This action cannot be undone.')) {
            return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = employeeBaseUrl + '/' + employeeId;

        const csrfToken = document.querySelector(
            '#employeeForm input[name="_token"]'
        ).value;

        form.innerHTML = `
            <input type="hidden" name="_token" value="${csrfToken}">
            <input type="hidden" name="_method" value="DELETE">
        `;

        document.body.appendChild(form);
        form.submit();
    }

    // Prevent submitting an edit request until an employee is selected.
    document.getElementById('employeeForm').addEventListener('submit', function (event) {
        if (currentMode === 'edit' && !document.getElementById('employee_id').value) {
            event.preventDefault();
            alert('Please select an employee to edit.');
        }
    });

    // Initialize the page based on whether an employee was passed by the controller.
    @if(isset($selectedEmployee))
        setMode('edit');
    @else
        setMode('add');
    @endif
</script>
@endsection
