
@extends('layouts.app')

@section('title', 'Leave Management')

@section('content')

@include('partials.navbar-admin', ['activePage' => 'leave'])

<style>
    html {
        scrollbar-gutter: stable;
    }

    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        background: var(--color-background);
        font-family: 'Inter', Arial, sans-serif;
        color: var(--color-text);
    }

    .leave-management {
        width: 100%;
        min-width: 0;
        margin: 0;
        padding: clamp(22px, 3vw, 44px) clamp(18px, 3vw, 55px);
    }

    .leave-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 30px;
    }

    .section-label {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .8px;
        margin-bottom: 7px;
    }

    .leave-header h1 {
        font-size: clamp(27px, 2.3vw, 36px);
        font-weight: 650;
        line-height: 1.2;
        margin: 0;
    }

    .leave-header p {
        color: var(--color-muted);
        font-size: 14px;
        margin: 8px 0 0;
    }

    .header-caption {
        padding: 10px 14px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 500;
    }

    /* Feedback messages */

    .feedback-message {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-left: 4px solid var(--color-primary);
        border-radius: 11px;
        padding: 14px 17px;
        margin-bottom: 18px;
        color: var(--color-primary);
        font-size: 13px;
        font-weight: 500;
    }

    .feedback-message.error {
        border-left-color: #A13C32;
        color: #A13C32;
    }

    /* Overview cards */

    .leave-overview {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 34px;
    }

    .overview-card {
        min-height: 118px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 20px 22px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .overview-card.pending {
        background: var(--color-primary);
        border-color: var(--color-primary);
    }

    .overview-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .overview-label {
        color: var(--color-muted);
        font-size: 13px;
        font-weight: 500;
    }

    .pending .overview-label {
        color: var(--color-background);
        opacity: .85;
    }

    .overview-icon {
        width: 33px;
        height: 33px;
        border-radius: 10px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        font-weight: 700;
    }

    .pending .overview-icon {
        background: rgba(0, 0, 0, .12);
        color: var(--color-background);
    }

    .overview-number {
        display: block;
        color: var(--color-text);
        font-size: 34px;
        font-weight: 650;
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }

    .pending .overview-number {
        color: var(--color-background);
    }

    /* Sections */

    .leave-section {
        margin-bottom: 32px;
        min-width: 0;
    }

    .section-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 15px;
    }

    .section-heading-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .section-heading h2 {
        font-size: 19px;
        font-weight: 650;
        line-height: 1.25;
        margin: 0;
    }

    .section-count {
        color: var(--color-primary);
        background: var(--color-surface-alt);
        font-size: 12px;
        font-weight: 600;
        border-radius: 20px;
        padding: 6px 10px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .collapse-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 29px;
        height: 29px;
        padding: 0;
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        color: var(--color-primary);
        cursor: pointer;
        border-radius: 9px;
        flex-shrink: 0;
    }

    .collapse-toggle:hover {
        background: var(--color-surface-alt);
    }

    .collapse-arrow {
        display: inline-block;
        font-size: 11px;
        line-height: 1;
        transition: transform .2s ease;
    }

    .collapse-toggle[aria-expanded="false"] .collapse-arrow {
        transform: rotate(-90deg);
    }

    .pending-requests-body.is-collapsed,
    .request-history-body.is-collapsed {
        display: none;
    }

    /* Request cards */

    .pending-requests-body,
    .request-history-body {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .leave-card {
        min-width: 0;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 21px;
        box-shadow: 0 3px 12px var(--color-shadow);
    }

    .leave-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .employee-name {
        font-size: 14px;
        font-weight: 650;
        margin: 0 0 5px;
        color: var(--color-text);
    }

    .employee-department {
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .status {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 650;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .status.pending {
        background: var(--color-surface-alt);
        color: var(--color-text);
    }

    .status.approved,
    .status.accepted {
        background: var(--color-surface-alt);
        color: var(--color-primary);
    }

    .status.rejected,
    .status.denied {
        background: rgba(161, 60, 50, .12);
        color: #D9786F;
    }

    .leave-details {
        margin-top: 19px;
        padding-top: 15px;
        border-top: 1px solid var(--color-border);
    }

    .leave-dates {
        font-size: 12px;
        font-weight: 650;
        line-height: 1.5;
        color: var(--color-text);
        margin-bottom: 7px;
    }

    .leave-reason {
        color: var(--color-muted);
        font-size: 12px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    /* Action buttons */

    .leave-actions {
        display: flex;
        gap: 10px;
        margin-top: 19px;
    }

    .leave-actions form {
        flex: 1;
        min-width: 0;
        display: flex;
    }

    .leave-button {
        width: 100%;
        min-height: 40px;
        border-radius: 10px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease;
    }

    .deny-button {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        color: var(--color-muted);
    }

    .accept-button {
        background: var(--color-primary);
        border: 1px solid var(--color-primary);
        color: var(--color-background);
    }

    .deny-button:hover {
        background: rgba(161, 60, 50, .12);
        border-color: rgba(161, 60, 50, .35);
        color: #D9786F;
    }

    .accept-button:hover {
        background: var(--color-primary-dark);
        border-color: var(--color-primary-dark);
    }

    /* Request history */

    .history-card {
        min-height: 145px;
    }

    .history-details {
        margin-top: 17px;
        padding-top: 14px;
        border-top: 1px solid var(--color-border);
    }

    .reviewed-by {
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.6;
        margin-top: 9px;
        overflow-wrap: anywhere;
    }

    .history-footer {
        color: var(--color-muted);
        font-size: 11px;
        margin-top: 16px;
        padding-top: 13px;
        border-top: 1px solid var(--color-border);
    }

    .empty-state {
        grid-column: 1 / -1;
        padding: 25px;
        text-align: center;
        color: var(--color-muted);
        font-size: 13px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 14px;
    }

    /* Responsive layout */

    @media (min-width: 1500px) {
        .pending-requests-body,
        .request-history-body {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .leave-card {
            padding: 24px;
        }
    }

    @media (max-width: 900px) {
        .pending-requests-body,
        .request-history-body {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .header-caption {
            display: none;
        }
    }

    @media (max-width: 600px) {
        .leave-management {
            padding: 22px 17px 30px;
        }

        .leave-header {
            margin-bottom: 24px;
        }

        .leave-header h1 {
            font-size: 27px;
        }

        .leave-header p {
            font-size: 12px;
        }

        .leave-overview {
            gap: 9px;
            margin-bottom: 28px;
        }

        .overview-card {
            min-height: 94px;
            padding: 12px;
            border-radius: 13px;
        }

        .overview-label {
            font-size: 10px;
        }

        .overview-icon {
            display: none;
        }

        .overview-number {
            font-size: 27px;
        }

        .section-heading h2 {
            font-size: 16px;
        }

        .section-count {
            font-size: 10px;
            padding: 5px 8px;
        }

        .pending-requests-body,
        .request-history-body {
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }

        .leave-card {
            padding: 16px;
            border-radius: 14px;
        }

        .employee-name {
            font-size: 13px;
        }

        .employee-department {
            font-size: 10px;
        }

        .leave-dates {
            font-size: 11px;
        }

        .leave-reason {
            font-size: 11px;
        }

        .leave-button {
            min-height: 38px;
        }
    }

    @media (max-width: 360px) {
        .leave-management {
            padding-left: 13px;
            padding-right: 13px;
        }

        .overview-card {
            padding: 10px;
        }

        .overview-label {
            font-size: 9px;
        }

        .overview-number {
            font-size: 24px;
        }

        .section-heading {
            gap: 6px;
        }

        .section-heading h2 {
            font-size: 15px;
        }

        .section-count {
            font-size: 9px;
        }
    }

    .leave-message {
        margin: 0 0 16px;
        padding: 12px 14px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-primary);
        font-size: 13px;
        font-weight: 600;
    }

    .leave-message.error {
        border-color: rgba(198, 91, 91, .45);
        color: #C65B5B;
    }
</style>

@php
    $pendingRequests = $leaveRequests->filter(
        fn ($r) => strtolower($r->status) === 'pending'
    );

    $approvedRequests = $leaveRequests->filter(
        fn ($r) => in_array(strtolower($r->status), ['approved', 'accepted'], true)
    );

    $rejectedRequests = $leaveRequests->filter(
        fn ($r) => in_array(strtolower($r->status), ['rejected', 'denied'], true)
    );

    $reviewedRequests = $leaveRequests->filter(
        fn ($r) => strtolower($r->status) !== 'pending'
    );
@endphp

<main class="leave-management">

    @if (session('success'))
        <div class="feedback-message">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="feedback-message error">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Page heading -->

    <header class="leave-header">
        <div>
            <div class="section-label">TEAM TIME OFF</div>

            <h1>Leave Management</h1>

            <p>Review requests and manage your team's time off.</p>
        </div>

        <div class="header-caption">
            Leave administration
        </div>
    </header>

    @if(session('success'))
        <div class="leave-message" role="status">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="leave-message error" role="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Leave Overview -->

    <section class="leave-overview">

        <div class="overview-card pending">
            <div class="overview-top">
                <span class="overview-label">Pending</span>
                <span class="overview-icon">◷</span>
            </div>

            <span class="overview-number">{{ $pendingRequests->count() }}</span>
        </div>

        <div class="overview-card">
            <div class="overview-top">
                <span class="overview-label">Accepted</span>
                <span class="overview-icon">✓</span>
            </div>

            <span class="overview-number">{{ $approvedRequests->count() }}</span>
        </div>

        <div class="overview-card">
            <div class="overview-top">
                <span class="overview-label">Denied</span>
                <span class="overview-icon">×</span>
            </div>

            <span class="overview-number">{{ $rejectedRequests->count() }}</span>
        </div>

    </section>

    <!-- Pending Requests -->

    <section class="leave-section">

        <div class="section-heading">
            <div class="section-heading-left">
                <button
                    type="button"
                    class="collapse-toggle"
                    id="toggle-pending-requests"
                    aria-expanded="true"
                    aria-controls="pending-requests-body"
                    aria-label="Toggle Pending Requests"
                >
                    <span class="collapse-arrow" aria-hidden="true">&#9660;</span>
                </button>

                <h2>Pending Requests</h2>
            </div>

            <span class="section-count">
                {{ $pendingRequests->count() }} incoming
            </span>
        </div>

        <div class="pending-requests-body" id="pending-requests-body">

            @forelse ($pendingRequests as $leaveRequest)

                @php
                    $employee = $leaveRequest->employee;
                    $user = $employee?->user;

                    $employeeName = $user
                        ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))
                        : 'Unknown Employee';

                    $employeeName = $employeeName !== ''
                        ? $employeeName
                        : 'Unknown Employee';

                    $departmentName = $employee?->department?->department_name ?? 'General';

                    $start = $leaveRequest->start_date;
                    $end = $leaveRequest->end_date;

                    $days = (int) ($leaveRequest->scheduled_work_days ?? 0);

                    $statusLower = strtolower($leaveRequest->status);

                    $statusBadgeClass = match ($statusLower) {
                        'approved', 'accepted' => 'approved',
                        'rejected', 'denied' => 'rejected',
                        default => 'pending',
                    };
                @endphp

                <article class="leave-card" data-request-id="{{ $leaveRequest->request_id }}">

                    <div class="leave-card-header">
                        <div>
                            <h3 class="employee-name">{{ $employeeName }}</h3>

                            <div class="employee-department">
                                {{ $departmentName }}

                                @if (!empty($employee?->employee_id))
                                    · EMP-{{ str_pad((string) $employee->employee_id, 3, '0', STR_PAD_LEFT) }}
                                @endif
                            </div>
                        </div>

                        <span class="status {{ $statusBadgeClass }}">
                            {{ ucfirst($leaveRequest->status) }}
                        </span>
                    </div>

                    <div class="leave-details">
                        <div class="leave-dates">
                            @if ($start->isSameDay($end))
                                {{ $start->format('M j, Y') }}
                            @elseif ($start->isSameMonth($end))
                                {{ $start->format('M j') }}–{{ $end->format('j, Y') }}
                            @else
                                {{ $start->format('M j, Y') }}–{{ $end->format('M j, Y') }}
                            @endif

                            · {{ $leaveRequest->leave_type }} · {{ $days }}
                            {{ \Illuminate\Support\Str::plural('working day', $days) }}
                        </div>

                        <div class="leave-reason">
                            Reason: {{ $leaveRequest->reason ?: 'No reason provided' }}
                        </div>
                    </div>

                    <div class="leave-actions">

                        <form
                            method="POST"
                            action="{{ route('admin.leave-requests.update-status', $leaveRequest->request_id) }}"
                        >
                            @csrf
                            @method('PATCH')

                            <input type="hidden" name="status" value="Rejected">

                            <button type="submit" class="leave-button deny-button">
                                Deny
                            </button>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('admin.leave-requests.update-status', $leaveRequest->request_id) }}"
                        >
                            @csrf
                            @method('PATCH')

                            <input type="hidden" name="status" value="Approved">

                            <button type="submit" class="leave-button accept-button">
                                Accept
                            </button>
                        </form>

                    </div>

                </article>

            @empty

                <div class="empty-state">
                    No pending leave requests.
                </div>

            @endforelse

        </div>

    </section>

    <!-- Request History -->

    <section class="leave-section">

        <div class="section-heading">
            <div class="section-heading-left">
                <button
                    type="button"
                    class="collapse-toggle"
                    id="toggle-request-history"
                    aria-expanded="false"
                    aria-controls="request-history-body"
                    aria-label="Toggle Request History"
                >
                    <span class="collapse-arrow" aria-hidden="true">&#9660;</span>
                </button>

                <h2>Request History</h2>
            </div>

            <span class="section-count">
                {{ $reviewedRequests->count() }} reviewed
            </span>
        </div>

        <div class="request-history-body is-collapsed" id="request-history-body">

            @forelse ($reviewedRequests as $leaveRequest)

                @php
                    $employee = $leaveRequest->employee;
                    $user = $employee?->user;

                    $employeeName = $user
                        ? trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''))
                        : 'Unknown Employee';

                    $employeeName = $employeeName !== ''
                        ? $employeeName
                        : 'Unknown Employee';

                    $departmentName = $employee?->department?->department_name ?? 'General';

                    $start = $leaveRequest->start_date;
                    $end = $leaveRequest->end_date;

                    $days = (int) ($leaveRequest->scheduled_work_days ?? 0);

                    $statusLower = strtolower($leaveRequest->status);

                    $statusBadgeClass = match ($statusLower) {
                        'approved', 'accepted' => 'approved',
                        'rejected', 'denied' => 'rejected',
                        default => 'pending',
                    };

                    $reviewerUser = $leaveRequest->reviewer?->user;

                    $reviewerName = $reviewerUser
                        ? trim(($reviewerUser->first_name ?? '') . ' ' . ($reviewerUser->last_name ?? ''))
                        : null;
                @endphp

                <article class="leave-card history-card" data-request-id="{{ $leaveRequest->request_id }}">

                    <div class="leave-card-header">
                        <div>
                            <h3 class="employee-name">{{ $employeeName }}</h3>

                            <div class="employee-department">
                                {{ $departmentName }}

                                @if (!empty($employee?->employee_id))
                                    · EMP-{{ str_pad((string) $employee->employee_id, 3, '0', STR_PAD_LEFT) }}
                                @endif
                            </div>
                        </div>

                        <span class="status {{ $statusBadgeClass }}">
                            {{ ucfirst($leaveRequest->status) }}
                        </span>
                    </div>

                    <div class="history-details">
                        <div class="leave-dates">
                            @if ($start->isSameDay($end))
                                {{ $start->format('M j, Y') }}
                            @elseif ($start->isSameMonth($end))
                                {{ $start->format('M j') }}–{{ $end->format('j, Y') }}
                            @else
                                {{ $start->format('M j, Y') }}–{{ $end->format('M j, Y') }}
                            @endif

                            · {{ $leaveRequest->leave_type }} · {{ $days }}
                            {{ \Illuminate\Support\Str::plural('working day', $days) }}
                        </div>

                        <div class="reviewed-by">
                            @if (!empty($leaveRequest->reviewed_by))
                                {{ ucfirst($statusLower) }} by
                                {{ $reviewerName ?: ('Admin #' . $leaveRequest->reviewed_by) }}
                            @elseif (!empty($leaveRequest->reason))
                                Reason: {{ $leaveRequest->reason }}
                            @endif
                        </div>
                    </div>

                </article>

            @empty

                <div class="empty-state">
                    No reviewed requests yet.
                </div>

            @endforelse

        </div>

        <div class="history-footer">
            All {{ $leaveRequests->count() }}
            {{ \Illuminate\Support\Str::plural('request', $leaveRequests->count()) }} shown
        </div>

    </section>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggles = [
            {
                btnId: 'toggle-pending-requests',
                bodyId: 'pending-requests-body'
            },
            {
                btnId: 'toggle-request-history',
                bodyId: 'request-history-body'
            },
        ];

        toggles.forEach(function ({ btnId, bodyId }) {
            const toggleBtn = document.getElementById(btnId);
            const bodyEl = document.getElementById(bodyId);

            if (!toggleBtn || !bodyEl) return;

            toggleBtn.addEventListener('click', function () {
                const isExpanded = toggleBtn.getAttribute('aria-expanded') === 'true';

                toggleBtn.setAttribute('aria-expanded', String(!isExpanded));

                bodyEl.classList.toggle('is-collapsed', isExpanded);
            });
        });
    });
</script>

@endsection
