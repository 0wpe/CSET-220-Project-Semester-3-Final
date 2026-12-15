
@extends('layouts.app')

@section('title', 'Attendance')

@section('content')

@include('partials.navbar-admin', ['activePage' => 'attendance'])

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: var(--color-background);
        font-family: 'Inter', sans-serif;
        color: var(--color-text);
    }

    .attendance-page {
        width: 100%;
        padding: clamp(22px, 3vw, 44px);
    }

    /* Header */

    .attendance-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 24px;
        margin-bottom: 28px;
    }

    .eyebrow {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 8px;
    }

    .page-title {
        font-size: clamp(28px, 2.2vw, 36px);
        font-weight: 700;
        letter-spacing: -1px;
        margin: 0;
        color: var(--color-text);
    }

    .page-subtitle {
        color: var(--color-muted);
        font-size: 14px;
        margin: 8px 0 0;
    }

    /* Filters */

    .filters {
        display: grid;
        grid-template-columns: minmax(180px, 220px) minmax(200px, 250px);
        gap: 12px;
    }

    .filter-select {
        width: 100%;
        height: 46px;
        padding: 0 14px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 11px;
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
        font-weight: 500;
        outline: none;
        cursor: pointer;
    }

    .filter-select:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(23, 100, 84, .08);
    }

    /* Summary */

    .attendance-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }

    .summary-card {
        min-height: 132px;
        padding: 22px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 4px 16px var(--color-shadow);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .summary-card.present {
        background: var(--color-primary);
        border-color: var(--color-primary);
    }

    .summary-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .summary-label {
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 600;
    }

    .summary-card.present .summary-label {
        color: var(--color-background);
        opacity: .85;
    }

    .summary-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 700;
    }

    .summary-card.present .summary-icon {
        background: rgba(255, 255, 255, .15);
        color: var(--color-background);
    }

    .summary-number {
        color: var(--color-text);
        font-size: clamp(30px, 2.5vw, 38px);
        font-weight: 700;
        line-height: 1;
        letter-spacing: -1px;
    }

    .summary-card.present .summary-number {
        color: var(--color-background);
    }

    .summary-description {
        color: var(--color-muted);
        font-size: 11px;
        margin-top: 7px;
    }

    .summary-card.present .summary-description {
        color: var(--color-background);
        opacity: .85;
    }

    /* Currently clocked in */

    .clocked-in-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 20px 24px;
        margin-bottom: 28px;
    }

    .banner-heading {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .live-indicator {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #26966D;
        box-shadow: 0 0 0 5px rgba(38, 150, 109, .12);
        flex-shrink: 0;
    }

    .banner-title {
        color: var(--color-primary);
        font-size: 14px;
        font-weight: 700;
    }

    .banner-subtitle {
        color: var(--color-muted);
        font-size: 11px;
        margin-top: 4px;
    }

    .banner-names {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
    }

    .clocked-person {
        padding: 8px 12px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 9px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 600;
    }

    /* Employee section */

    .employee-section {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 18px;
        padding: 24px;
        box-shadow: 0 4px 16px var(--color-shadow);
    }

    .employee-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .employee-heading h2 {
        font-size: 18px;
        font-weight: 700;
        margin: 0;
        color: var(--color-text);
    }

    .employee-count {
        color: var(--color-primary);
        background: var(--color-surface-alt);
        border-radius: 20px;
        padding: 7px 11px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .employee-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .employee-card {
        min-width: 0;
        min-height: 112px;
        padding: 17px;
        background: var(--color-background);
        border: 1px solid var(--color-border);
        border-radius: 13px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        grid-template-rows: auto auto;
        align-items: center;
        column-gap: 12px;
        row-gap: 12px;
        transition: border-color .2s, transform .2s;
    }

    .employee-card:hover {
        border-color: var(--color-primary);
        transform: translateY(-2px);
    }

    .employee-identity {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .employee-avatar {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--color-surface-alt);
        border-radius: 12px;
        color: var(--color-primary);
        font-size: 12px;
        font-weight: 700;
    }

    .employee-name {
        color: var(--color-text);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 4px;
        overflow-wrap: anywhere;
    }

    .employee-department {
        color: var(--color-muted);
        font-size: 11px;
    }

    .employee-status {
        justify-self: end;
        align-self: start;
        padding: 6px 10px;
        border-radius: 20px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .employee-status.absent {
        background: rgba(164, 92, 44, .13);
        color: #C98A5C;
    }

    .employee-status.on-leave {
        background: rgba(217, 144, 47, .16);
        color: #B7772F;
    }

    .employee-status.scheduled {
        background: var(--color-background);
        color: var(--color-muted);
    }

    .employee-status.clocked-in {
        background: rgba(50, 109, 153, .13);
        color: #6DAAD5;
    }

    .employee-time {
        grid-column: 1;
        color: var(--color-muted);
        font-size: 11px;
    }

    .employee-hours {
        grid-column: 2;
        grid-row: 2;
        justify-self: end;
        color: var(--color-text);
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    /* Empty state */

    .empty-attendance {
        grid-column: 1 / -1;
        padding: 35px 20px;
        text-align: center;
        color: var(--color-muted);
        font-size: 13px;
        background: var(--color-background);
        border: 1px dashed var(--color-border);
        border-radius: 13px;
    }

    /* Responsive */

    @media (max-width: 1100px) {
        .attendance-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .filters {
            width: 100%;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .employee-list {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 700px) {
        .attendance-page {
            padding: 22px 16px 30px;
        }

        .attendance-summary {
            gap: 10px;
        }

        .summary-card {
            min-height: 110px;
            padding: 15px;
        }

        .summary-number {
            font-size: 29px;
        }

        .clocked-in-banner {
            align-items: flex-start;
            flex-direction: column;
            padding: 18px;
            gap: 16px;
        }

        .banner-names {
            justify-content: flex-start;
        }

        .employee-section {
            padding: 17px;
        }

        .employee-list {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    @media (max-width: 420px) {
        .filters {
            grid-template-columns: 1fr;
        }

        .attendance-summary {
            gap: 8px;
        }

        .summary-card {
            min-height: 100px;
            padding: 12px;
        }

        .summary-label {
            font-size: 10px;
        }

        .summary-number {
            font-size: 25px;
        }

        .summary-icon {
            width: 27px;
            height: 27px;
            font-size: 11px;
        }

        .employee-section {
            padding: 14px;
        }

        .employee-card {
            padding: 13px;
        }
    }

    /* Desktop: trim vertical spacing so a typical day fits without scrolling */
    @media (min-width: 1100px) {
        .attendance-page {
            padding-top: 28px;
            padding-bottom: 24px;
        }

        .summary-card {
            min-height: 104px;
        }

        .attendance-page > header,
        .attendance-page > .attendance-header {
            margin-bottom: 18px;
        }

        .clocked-in-banner {
            padding: 14px 22px;
            margin-bottom: 20px;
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

<main class="attendance-page">

    <!-- Page Heading -->
    <div class="attendance-header">

        <div>
            <div class="eyebrow">TEAM ATTENDANCE</div>

            <h1 class="page-title">Attendance</h1>

            <p class="page-subtitle">
                Who’s here, and how the day is going.
            </p>
        </div>

        <!-- Filters -->
        <form
            method="GET"
            action="{{ url()->current() }}"
            class="filters"
        >

            <input
                type="date"
                name="date"
                class="filter-select"
                value="{{ $selectedDate }}"
                onchange="this.form.submit()"
                aria-label="Select attendance date"
            >

            <select
                name="department_id"
                class="filter-select"
                onchange="this.form.submit()"
                aria-label="Select department"
            >
                <option value="">All departments</option>

                @foreach ($departments as $department)
                    <option
                        value="{{ $department->department_id }}"
                        {{ (string) $selectedDepartment === (string) $department->department_id ? 'selected' : '' }}
                    >
                        {{ $department->department_name }}
                    </option>
                @endforeach

            </select>

        </form>

    </div>

    <!-- Attendance Summary -->
    <section class="attendance-summary">

        <div class="summary-card present">

            <div class="summary-top">
                <span class="summary-label">Present</span>
                <span class="summary-icon">P</span>
            </div>

            <div>
                <div class="summary-number">
                    {{ $presentCount }}
                </div>

                <div class="summary-description">
                    Employees present {{ $selectedDate === now()->toDateString() ? 'today' : 'this day' }}
                </div>
            </div>

        </div>

        <div class="summary-card">

            <div class="summary-top">
                <span class="summary-label">Absent</span>
                <span class="summary-icon">A</span>
            </div>

            <div>
                <div class="summary-number">
                    {{ $absentCount }}
                </div>

                <div class="summary-description">
                    Employees absent {{ $selectedDate === now()->toDateString() ? 'today' : 'this day' }}
                </div>
            </div>

        </div>

        <div class="summary-card">

            <div class="summary-top">
                <span class="summary-label">Clocked in</span>
                <span class="summary-icon">C</span>
            </div>

            <div>
                <div class="summary-number">
                    {{ $clockedInCount }}
                </div>

                <div class="summary-description">
                    Currently working
                </div>
            </div>

        </div>

    </section>

    <!-- Currently Clocked In -->
    <section class="clocked-in-banner">

        <div class="banner-heading">

            <span class="live-indicator"></span>

            <div>
                <div class="banner-title">
                    Currently clocked in · {{ $clockedInCount }} {{ $clockedInCount === 1 ? 'employee' : 'employees' }}
                </div>

                <div class="banner-subtitle">
                    Employees who have started their shift
                </div>
            </div>

        </div>

        <div class="banner-names">

            @forelse ($clockedInEmployees as $employee)
                <span class="clocked-person">
                    {{ $employee->employee_name }}
                </span>
            @empty
                <span class="clocked-person">
                    Nobody is currently clocked in
                </span>
            @endforelse

        </div>

    </section>

    <!-- Employee Attendance -->
    <section class="employee-section">

        <div class="employee-heading">

            <h2>Employee attendance</h2>

            <span class="employee-count">
                {{ $employeeCount }} {{ $employeeCount === 1 ? 'employee' : 'employees' }}
            </span>

        </div>

        <div class="employee-list">

            @forelse ($attendanceData as $employee)

                <article class="employee-card">

                    <div class="employee-identity">

                        <div class="employee-avatar">
                            @if ($employee->photo_url)
                                <img src="{{ $employee->photo_url }}" alt="" loading="lazy">
                            @else
                                {{ $employee->initials }}
                            @endif
                        </div>

                        <div>
                            <div class="employee-name">
                                {{ $employee->employee_name }}
                            </div>

                            <div class="employee-department">
                                {{ $employee->department }} · EMP-{{ str_pad($employee->employee_id, 3, '0', STR_PAD_LEFT) }}
                            </div>
                        </div>

                    </div>

                    <span class="employee-status
                        {{ $employee->status === 'Absent' ? 'absent' : '' }}
                        {{ $employee->status === 'Clocked in' ? 'clocked-in' : '' }}
                        {{ $employee->status === 'On leave' ? 'on-leave' : '' }}
                        {{ $employee->status === 'Scheduled' ? 'scheduled' : '' }}">
                        {{ $employee->status }}
                    </span>

                    <div class="employee-time">
                        In {{ $employee->clock_in ?? '—' }}
                        ·
                        Out {{ $employee->clock_out ?? '—' }}
                    </div>

                    <div class="employee-hours">
                        {{ $employee->hours }}
                    </div>

                </article>

            @empty

                <div class="empty-attendance">
                    No employees have scheduled shifts for this date and department.
                </div>

            @endforelse

        </div>

    </section>

</main>

@endsection
