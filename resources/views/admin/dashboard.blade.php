
@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')

@include('partials.navbar-admin', ['activePage' => 'dashboard'])

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: var(--color-background);
        font-family: 'Inter', Arial, sans-serif;
        color: var(--color-text);
    }

    .dashboard-container {
        width: 100%;
        min-width: 0;
        margin: 0;
        padding: clamp(22px, 3vw, 44px) clamp(18px, 3vw, 55px);
    }

    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        flex-wrap: wrap;
    }

    .workspace-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .8px;
        color: var(--color-primary);
        margin-bottom: 7px;
    }

    .dashboard-title {
        font-size: clamp(27px, 2.3vw, 36px);
        font-weight: 650;
        line-height: 1.2;
        margin: 0;
        color: var(--color-text);
    }

    .dashboard-description {
        font-size: 14px;
        color: var(--color-muted);
        margin: 8px 0 0;
    }

    .dashboard-date {
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 500;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        padding: 10px 14px;
    }

    /* Feedback messages */

    .dashboard-alert {
        margin-top: 22px;
        padding: 13px 16px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.6;
        background: var(--color-surface);
        color: var(--color-text);
    }

    .dashboard-alert ul {
        margin: 6px 0 0;
        padding-left: 20px;
    }

    .dashboard-alert li + li {
        margin-top: 3px;
    }

    .dashboard-alert.success {
        border-color: var(--color-primary);
    }

    /* Statistics */

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-top: 32px;
    }

    .stat-card {
        min-height: 130px;
        padding: 21px 22px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 17px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .stat-card.primary {
        background: var(--color-primary);
        border-color: var(--color-primary);
    }

    .stat-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .stat-label {
        font-size: 13px;
        font-weight: 500;
        color: var(--color-muted);
    }

    .stat-card.primary .stat-label {
        color: var(--color-background);
    }

    .stat-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 16px;
        font-weight: 700;
    }

    .stat-card.primary .stat-icon {
        background: var(--color-background);
        color: var(--color-primary);
    }

    .stat-number {
        display: block;
        font-size: clamp(30px, 3vw, 40px);
        font-weight: 650;
        line-height: 1;
        color: var(--color-text);
        font-variant-numeric: tabular-nums;
    }

    .stat-card.primary .stat-number {
        color: var(--color-background);
    }

    /* Dashboard columns */

    .dashboard-content-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(320px, .85fr);
        gap: 24px;
        align-items: start;
        margin-top: 30px;
    }

    .dashboard-column {
        min-width: 0;
    }

    .section-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin: 0 0 14px;
    }

    .section-heading h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 650;
        color: var(--color-text);
    }

    .section-count {
        font-size: 12px;
        font-weight: 600;
        color: var(--color-primary);
        background: var(--color-surface-alt);
        padding: 6px 10px;
        border-radius: 20px;
        white-space: nowrap;
    }

    /* Employee profiles */

    .employee-card {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 17px;
        padding: 18px;
    }

    .employee-search {
        width: 100%;
        height: 44px;
        padding: 0 14px;
        border: 1px solid var(--color-border);
        outline: none;
        border-radius: 10px;
        background: var(--color-surface-alt);
        font-family: inherit;
        font-size: 13px;
        color: var(--color-text);
        margin-bottom: 8px;
    }

    .employee-search:focus {
        border-color: var(--color-primary);
        background: var(--color-surface);
    }

    .employee-search::placeholder {
        color: var(--color-muted);
    }

    .employee-row {
        min-height: 72px;
        padding: 12px 5px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid var(--color-border);
        gap: 14px;
    }

    .employee-row:last-child {
        border-bottom: none;
    }

    .employee-info {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .employee-avatar {
        width: 39px;
        height: 39px;
        flex-shrink: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 13px;
        font-weight: 700;
    }

    .employee-name {
        font-size: 13px;
        font-weight: 650;
        color: var(--color-text);
    }

    .employee-details {
        margin-top: 4px;
        font-size: 11px;
        color: var(--color-muted);
    }

    .view-link {
        font-size: 12px;
        font-weight: 600;
        color: var(--color-primary);
        text-decoration: none;
        white-space: nowrap;
    }

    .view-link:hover {
        color: var(--color-primary-dark);
        text-decoration: underline;
    }

    /* Leave requests */

    .leave-list {
        display: flex;
        flex-direction: column;
        gap: 13px;
        width: 100%;
        height: 390px;
        max-height: 390px;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 12px 8px 12px 12px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 17px;
        scrollbar-width: thin;
        scrollbar-color: var(--color-border) transparent;
    }

    .leave-list::-webkit-scrollbar {
        width: 6px;
    }

    .leave-list::-webkit-scrollbar-thumb {
        background: var(--color-border);
        border-radius: 10px;
    }

    .leave-list::-webkit-scrollbar-track {
        background: transparent;
    }

    .leave-card {
        flex-shrink: 0;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 19px;
    }

    .leave-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .leave-name {
        font-size: 14px;
        font-weight: 650;
        color: var(--color-text);
    }

    .pending-badge {
        padding: 5px 10px;
        border-radius: 20px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        color: var(--color-text);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .leave-details {
        margin-top: 13px;
        font-size: 12px;
        line-height: 1.6;
        color: var(--color-muted);
    }

    .leave-reason {
        margin-top: 8px;
        font-size: 12px;
        line-height: 1.5;
        color: var(--color-text);
        overflow-wrap: anywhere;
    }

    .leave-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 17px;
    }

    .leave-actions form {
        width: 100%;
        margin: 0;
    }

    .leave-button {
        width: 100%;
        min-height: 39px;
        border-radius: 10px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease;
    }

    .decline-button {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        color: var(--color-muted);
    }

    .approve-button {
        background: var(--color-primary);
        border: 1px solid var(--color-primary);
        color: var(--color-background);
    }

    .decline-button:hover {
        background: var(--color-surface-alt);
    }

    .approve-button:hover {
        background: var(--color-primary-dark);
        border-color: var(--color-primary-dark);
    }

    .empty-state {
        padding: 24px 15px;
        text-align: center;
        font-size: 13px;
        line-height: 1.6;
        color: var(--color-muted);
    }

    /* Employee list scrolling */

    .employee-list {
        height: 300px;
        max-height: 300px;
        overflow-y: auto;
        overflow-x: hidden;
        padding-right: 6px;
        box-sizing: border-box;
    }

    .employee-list::-webkit-scrollbar {
        width: 6px;
    }

    .employee-list::-webkit-scrollbar-thumb {
        background: #cbd8d2;
        border-radius: 10px;
    }

    .employee-list::-webkit-scrollbar-track {
        background: transparent;
    }

    /* Responsive layout */

    @media (max-width: 900px) {
        .dashboard-content-grid {
            grid-template-columns: minmax(0, 1fr);
            gap: 28px;
        }

        .dashboard-date {
            display: none;
        }
    }

    @media (max-width: 600px) {
        .dashboard-container {
            padding: 22px 17px 30px;
        }

        .dashboard-title {
            font-size: 27px;
        }

        .dashboard-description {
            font-size: 12px;
        }

        .stats-grid {
            gap: 9px;
            margin-top: 25px;
        }

        .stat-card {
            min-height: 100px;
            padding: 12px;
            border-radius: 13px;
        }

        .stat-label {
            font-size: 10px;
        }

        .stat-icon {
            display: none;
        }

        .stat-number {
            font-size: 27px;
            margin-top: 13px;
        }

        .dashboard-content-grid {
            margin-top: 26px;
            gap: 25px;
        }

        .section-heading h2 {
            font-size: 16px;
        }

        .employee-card {
            padding: 12px;
        }

        .employee-row {
            min-height: 65px;
            gap: 8px;
        }

        .employee-avatar {
            width: 34px;
            height: 34px;
            font-size: 11px;
        }

        .employee-name {
            font-size: 12px;
        }

        .employee-details {
            font-size: 10px;
        }

        .view-link {
            font-size: 11px;
        }

        .leave-card {
            padding: 15px;
        }

        .leave-list {
            height: 378px;
            max-height: 378px;
            padding: 10px 7px 10px 10px;
        }
    }

    @media (max-width: 360px) {
        .dashboard-container {
            padding-left: 13px;
            padding-right: 13px;
        }

        .stats-grid {
            gap: 7px;
        }

        .stat-card {
            padding: 10px;
        }

        .stat-label {
            font-size: 9px;
        }

        .stat-number {
            font-size: 24px;
        }

        .employee-info {
            gap: 8px;
        }

        .employee-details {
            font-size: 9px;
        }
    }


    .employee-avatar {
        overflow: hidden;
    }

    .employee-avatar img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
    }
</style>

<main class="dashboard-container">

    <header class="dashboard-header">
        <div>
            <div class="workspace-label">TEAM WORKSPACE</div>

            <h1 class="dashboard-title">Admin dashboard</h1>

            <p class="dashboard-description">
                A clear view of your people and their day.
            </p>
        </div>

        <div class="dashboard-date">
            Team overview
        </div>
    </header>

    {{-- Success message --}}

    @if(session('success'))
        <div class="dashboard-alert success" role="status">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation and general error messages --}}

    @if($errors->any())
        <div class="dashboard-alert" role="alert">
            <strong>Please check the following:</strong>

            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Statistics cards -->

    <section class="stats-grid">

        <div class="stat-card primary">
            <div class="stat-top">
                <span class="stat-label">Employees</span>
                <span class="stat-icon">♙</span>
            </div>

            <span class="stat-number">{{ $employeeCount }}</span>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">On the clock</span>
                <span class="stat-icon">◷</span>
            </div>

            <span class="stat-number">{{ $onClockCount }}</span>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">On leave</span>
                <span class="stat-icon">▣</span>
            </div>

            <span class="stat-number">{{ $onLeaveCount }}</span>
        </div>

    </section>

    <div class="dashboard-content-grid">

        <!-- Employee profiles -->

        <section class="dashboard-column">

            <div class="section-heading">
                <h2>Employee profiles</h2>

                <span class="section-count">
                    {{ $employeeCount }} total
                </span>
            </div>

            <div class="employee-card">

                <input
                    type="text"
                    class="employee-search"
                    id="employeeSearch"
                    placeholder="Search name or department"
                    aria-label="Search employees"
                    autocomplete="off"
                >

                <div class="employee-list" id="employeeList">

                    @forelse($employees as $employee)

                        @php
                            $firstName = $employee->user->first_name ?? '';
                            $lastName = $employee->user->last_name ?? '';

                            $employeeName = trim(
                                $firstName . ' ' . $lastName
                            );

                            $departmentName = $employee->department->department_name ?? '';

                            $searchText = strtolower(
                                $employeeName . ' ' .
                                $departmentName . ' ' .
                                ($employee->designation ?? '') . ' ' .
                                $employee->employee_id
                            );

                            $initials = strtoupper(
                                substr($firstName, 0, 1) .
                                substr($lastName, 0, 1)
                            );
                        @endphp

                        <div
                            class="employee-row"
                            data-search="{{ $searchText }}"
                        >

                            <div class="employee-info">

                                <div class="employee-avatar">
                                    @if ($employee->user?->profile_picture_url)
                                        <img src="{{ $employee->user->profile_picture_url }}" alt="" loading="lazy">
                                    @else
                                        {{ $initials ?: 'E' }}
                                    @endif
                                </div>

                                <div>
                                    <div class="employee-name">
                                        {{ $employeeName ?: 'Employee #' . $employee->employee_id }}
                                    </div>

                                    <div class="employee-details">
                                        {{ $employee->designation ?: 'No designation assigned' }}
                                        · EMP-{{ str_pad($employee->employee_id, 3, '0', STR_PAD_LEFT) }}
                                    </div>
                                </div>

                            </div>

                            <a
                                href="{{ route('admin.employees.edit', $employee->employee_id) }}"
                                class="view-link"
                            >
                                Edit →
                            </a>

                        </div>

                    @empty

                        <div class="empty-state">
                            No employees have been added yet.
                        </div>

                    @endforelse

                    <div
                        class="empty-state"
                        id="employeeSearchEmpty"
                        style="display: none;"
                    >
                        No employees match your search.
                    </div>

                </div>

            </div>

        </section>

        <!-- Leave requests -->

        <section class="dashboard-column">

            <div class="section-heading">
                <h2>Leave requests</h2>

                <span class="section-count">
                    {{ $pendingLeaveCount }} pending
                </span>
            </div>

            <div class="leave-list">

                @forelse($pendingLeaveRequests as $leaveRequest)

                    @php
                        $leaveEmployee = $leaveRequest->employee;
                        $leaveUser = $leaveEmployee->user ?? null;

                        $leaveEmployeeName = trim(
                            ($leaveUser->first_name ?? '') . ' ' .
                            ($leaveUser->last_name ?? '')
                        );

                        if ($leaveEmployeeName === '') {
                            $leaveEmployeeName = 'Employee #' . $leaveRequest->employee_id;
                        }

                        $startDate = $leaveRequest->start_date;
                        $endDate = $leaveRequest->end_date;

                        $dateLabel = $startDate
                            ? $startDate->format('M j')
                            : 'Date unavailable';

                        if ($endDate && $startDate && !$startDate->isSameDay($endDate)) {
                            $dateLabel .= '–' . $endDate->format('M j');
                        }
                    @endphp

                    <article class="leave-card">

                        <div class="leave-card-header">

                            <span class="leave-name">
                                {{ $leaveEmployeeName }}
                            </span>

                            <span class="pending-badge">
                                Pending
                            </span>

                        </div>

                        <div class="leave-details">

                            {{ $dateLabel }}
                            · {{ $leaveRequest->leave_type }}

                            @if($leaveRequest->submitted_at)
                                <br>
                                Submitted {{ $leaveRequest->submitted_at->format('M j, Y') }}
                            @endif

                        </div>

                        @if($leaveRequest->reason)
                            <div class="leave-reason">
                                {{ $leaveRequest->reason }}
                            </div>
                        @endif

                        <div class="leave-actions">

                            {{-- Decline request --}}

                            <form
                                method="POST"
                                action="{{ route('admin.leave-requests.update-status', $leaveRequest->request_id) }}"
                            >
                                @csrf
                                @method('PATCH')

                                <input
                                    type="hidden"
                                    name="status"
                                    value="Rejected"
                                >

                                <button
                                    type="submit"
                                    class="leave-button decline-button"
                                    onclick="return confirm('Are you sure you want to decline this leave request?')"
                                >
                                    Decline
                                </button>
                            </form>

                            {{-- Approve request --}}

                            <form
                                method="POST"
                                action="{{ route('admin.leave-requests.update-status', $leaveRequest->request_id) }}"
                            >
                                @csrf
                                @method('PATCH')

                                <input
                                    type="hidden"
                                    name="status"
                                    value="Approved"
                                >

                                <button
                                    type="submit"
                                    class="leave-button approve-button"
                                    onclick="return confirm('Are you sure you want to approve this leave request?')"
                                >
                                    Approve
                                </button>
                            </form>

                        </div>

                    </article>

                @empty

                    <div class="leave-card empty-state">
                        There are currently no pending leave requests.
                    </div>

                @endforelse

            </div>

        </section>

    </div>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        // Employee search

        const employeeSearch = document.getElementById('employeeSearch');
        const employeeRows = document.querySelectorAll('.employee-row');
        const searchEmpty = document.getElementById('employeeSearchEmpty');

        if (employeeSearch) {

            employeeSearch.addEventListener('input', function () {

                const searchValue = this.value.trim().toLowerCase();

                let visibleCount = 0;

                employeeRows.forEach(function (row) {

                    const employeeData = row.dataset.search || '';

                    const matches = employeeData.includes(searchValue);

                    row.style.display = matches ? 'flex' : 'none';

                    if (matches) {
                        visibleCount++;
                    }

                });

                if (searchEmpty) {
                    searchEmpty.style.display =
                        employeeRows.length > 0 && visibleCount === 0
                            ? 'block'
                            : 'none';
                }

            });

        }

    });
</script>

@endsection
