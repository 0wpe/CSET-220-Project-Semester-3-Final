
@extends('layouts.app')

@section('title', 'Leave Request')

@section('content')

@include('partials.navbar', ['activePage' => 'leave'])

<style>
    .leave-page {
        width: 100%;
        min-width: 0;
        padding: clamp(20px, 2.5vw, 44px) clamp(16px, 3vw, 55px);
        font-family: 'Inter', Arial, sans-serif;
        color: var(--color-text);
    }

    /* Page heading */

    .page-header {
        margin-bottom: clamp(24px, 2.5vw, 34px);
    }

    .eyebrow {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.1px;
        margin-bottom: 8px;
    }

    .page-title {
        font-size: clamp(26px, 2.4vw, 38px);
        font-weight: 700;
        letter-spacing: -1.1px;
        line-height: 1.2;
        margin: 0;
        color: var(--color-text);
    }

    .page-subtitle {
        color: var(--color-muted);
        font-size: clamp(13px, 0.9vw, 15px);
        margin: 8px 0 0;
    }

    /* Alerts */

    .alert {
        padding: 14px 17px;
        border-radius: 12px;
        margin-bottom: 18px;
        font-size: 13px;
        line-height: 1.5;
    }

    .alert-success {
        background: rgba(49, 150, 111, 0.14);
        color: var(--color-primary);
        border: 1px solid var(--color-border);
    }

    .alert-danger {
        background: rgba(220, 70, 70, 0.12);
        color: #D96B6B;
        border: 1px solid rgba(220, 70, 70, 0.25);
    }

    .alert ul {
        margin: 0;
        padding-left: 20px;
        text-align: left;
    }

    /* Main layout */

    .leave-content-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 25px;
        align-items: start;
    }

    .leave-form-section,
    .leave-history-section {
        min-width: 0;
    }

    .leave-form-section {
        display: flex;
        flex-direction: column;
        gap: 22px;
    }

    /* Leave balance */

    .balance-card {
        position: relative;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        min-height: 135px;
        padding: clamp(20px, 2vw, 28px);
        overflow: hidden;
        background: linear-gradient(120deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        border-radius: 18px;
        color: var(--color-background);
        box-shadow: 0 10px 25px var(--color-shadow);
    }

    .balance-card::after {
        content: "";
        position: absolute;
        width: 190px;
        height: 190px;
        right: -65px;
        top: -100px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 50%;
        box-shadow:
            0 0 0 24px rgba(255, 255, 255, 0.025),
            0 0 0 48px rgba(255, 255, 255, 0.02);
        pointer-events: none;
    }

    .balance-information,
    .balance-renewal {
        position: relative;
        z-index: 1;
    }

    .balance-label {
        color: var(--color-background);
        opacity: 0.85;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .balance-number {
        font-size: clamp(30px, 2.5vw, 40px);
        font-weight: 700;
        letter-spacing: -1px;
        line-height: 1.1;
        color: var(--color-background);
    }

    .balance-caption {
        color: var(--color-background);
        opacity: 0.8;
        font-size: 11px;
        margin-top: 7px;
    }

    .balance-renewal {
        align-self: flex-end;
        color: var(--color-background);
        opacity: 0.85;
        font-size: 11px;
        text-align: right;
        white-space: nowrap;
    }

    /* Form panel */

    .leave-form-panel {
        padding: clamp(18px, 2vw, 28px);
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 17px;
        box-shadow: 0 4px 15px var(--color-shadow);
    }

    .form-panel-heading {
        margin-bottom: 23px;
        padding-bottom: 17px;
        border-bottom: 1px solid var(--color-border);
    }

    .form-panel-heading h2 {
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -0.3px;
        margin: 0;
        color: var(--color-text);
    }

    .form-panel-heading p {
        color: var(--color-muted);
        font-size: 11px;
        margin: 6px 0 0;
    }

    .leave-form {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
    }

    .form-label {
        color: var(--color-text);
        font-size: 12px;
        font-weight: 700;
    }

    .form-control {
        width: 100%;
        min-width: 0;
        min-height: 48px;
        padding: 0 13px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
        outline: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .form-control:focus,
    .reason-input:focus {
        background: var(--color-surface);
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-shadow);
    }

    .date-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .date-fields .form-group {
        min-width: 0;
    }

    .date-fields input {
        min-width: 0;
    }

    .days-info {
        display: inline-flex;
        align-items: center;
        align-self: flex-start;
        gap: 7px;
        padding: 7px 11px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 9px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 600;
    }

    .days-info::before {
        content: "✓";
        font-size: 12px;
        font-weight: 700;
    }

    .reason-input {
        width: 100%;
        min-height: 125px;
        padding: 13px 14px;
        resize: vertical;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
        line-height: 1.6;
        outline: none;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    }

    .reason-input::placeholder {
        color: var(--color-muted);
    }

    .reason-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: var(--color-muted);
        font-size: 10px;
        margin-top: -3px;
    }

    .approval-note {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        padding: 12px 13px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 10px;
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
        margin: 0;
    }

    .approval-note::before {
        content: "i";
        display: flex;
        justify-content: center;
        align-items: center;
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        border-radius: 50%;
        background: var(--color-surface);
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
    }

    .submit-button {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        width: 100%;
        min-height: 50px;
        padding: 0 18px;
        background: var(--color-primary);
        border: 1px solid var(--color-primary);
        border-radius: 10px;
        color: var(--color-background);
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .submit-button:hover {
        background: var(--color-primary-dark);
        border-color: var(--color-primary-dark);
        transform: translateY(-1px);
    }

    /* Recent requests */

    .leave-history-panel {
        padding: clamp(18px, 2vw, 25px);
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 17px;
        box-shadow: 0 4px 15px var(--color-shadow);
    }

    .recent-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }

    .recent-heading h2 {
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -0.3px;
        margin: 0;
        color: var(--color-text);
    }

    .view-all {
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
    }

    .view-all:hover {
        text-decoration: underline;
    }

    .request-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .request-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        min-width: 0;
        min-height: 82px;
        padding: 14px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 12px;
    }

    .request-information {
        min-width: 0;
    }

    .request-title {
        color: var(--color-text);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 6px;
        overflow-wrap: anywhere;
    }

    .request-date {
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .request-status {
        flex-shrink: 0;
        padding: 6px 10px;
        background: rgba(49, 150, 111, 0.14);
        border-radius: 20px;
        color: var(--color-primary);
        font-size: 10px;
        font-weight: 700;
        text-align: center;
    }

    .history-footer {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 17px;
        padding-top: 15px;
        border-top: 1px solid var(--color-border);
        color: var(--color-muted);
        font-size: 10px;
    }

    .history-footer-mark {
        color: var(--color-primary);
        font-size: 13px;
        font-weight: 700;
    }

    /* Empty state */

    .empty-requests {
        padding: 30px 18px;
        background: var(--color-surface-alt);
        border: 1px dashed var(--color-border);
        border-radius: 12px;
        text-align: center;
    }

    .empty-requests-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        margin: 0 auto 12px;
        background: var(--color-surface);
        border-radius: 12px;
        color: var(--color-primary);
        font-size: 20px;
    }

    .empty-requests-title {
        color: var(--color-text);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .empty-requests-text {
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    /* Small phones */

    @media (max-width: 420px) {
        .leave-page {
            padding-left: 16px;
            padding-right: 16px;
        }

        .balance-card {
            align-items: flex-start;
            flex-direction: column;
            gap: 13px;
        }

        .balance-renewal {
            align-self: flex-start;
            text-align: left;
        }

        .date-fields {
            gap: 9px;
        }

        .form-control {
            padding-left: 9px;
            padding-right: 9px;
            font-size: 12px;
        }

        .request-card {
            align-items: flex-start;
        }

        .request-status {
            font-size: 9px;
            padding: 5px 8px;
        }
    }

    /* Tablet */

    @media (min-width: 768px) {
        .leave-content-grid {
            gap: 22px;
        }

        .leave-form-section {
            gap: 24px;
        }

        .balance-card {
            min-height: 145px;
        }

        .form-control {
            min-height: 51px;
            font-size: 14px;
        }

        .reason-input {
            min-height: 145px;
            font-size: 14px;
        }

        .submit-button {
            min-height: 54px;
            font-size: 14px;
        }

        .request-card {
            min-height: 90px;
            padding: 16px;
        }

        .request-title {
            font-size: 14px;
        }

        .request-date {
            font-size: 12px;
        }
    }

    /* Desktop */

    @media (min-width: 1100px) {
        .leave-content-grid {
            grid-template-columns: minmax(0, 1.15fr) minmax(320px, 0.85fr);
            gap: 26px;
        }

        .leave-form-section {
            gap: 22px;
        }

        .leave-history-panel {
            position: sticky;
            top: 24px;
        }

        .balance-card {
            min-height: 155px;
        }

        .leave-form-panel {
            padding: 26px;
        }

        .leave-form {
            gap: 21px;
        }

        .date-fields {
            gap: 16px;
        }

        .reason-input {
            min-height: 155px;
        }

        .submit-button {
            max-width: 260px;
        }

        .request-card {
            min-height: 95px;
            padding: 16px;
        }
    }

    /* Wide desktop */

    @media (min-width: 1500px) {
        .leave-content-grid {
            grid-template-columns: minmax(0, 1.2fr) minmax(360px, 0.8fr);
            gap: 34px;
        }

        .leave-form-panel,
        .leave-history-panel {
            padding: 29px;
        }

        .balance-card {
            min-height: 165px;
            padding: 30px;
        }

        .leave-form {
            gap: 23px;
        }

        .reason-input {
            min-height: 170px;
        }
    }

    /* Desktop: keep the request form within one screen */
    @media (min-width: 1100px) {
        .reason-input {
            min-height: 96px;
        }

        .balance-card {
            min-height: 120px;
        }

        /* Balance card moves above recent requests so the form fits on screen. */
        .leave-content-grid {
            grid-template-areas:
                "form balance"
                "form history";
            grid-template-rows: auto 1fr;
        }

        .leave-form-section {
            display: contents;
        }

        .leave-form-panel {
            grid-area: form;
        }

        .balance-card {
            grid-area: balance;
        }

        .leave-history-section {
            grid-area: history;
        }
    }
</style>

<main class="leave-page">

    {{-- Success Alert --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="text-align: center">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="text-align: center">
            @if ($errors->has('error'))
                {{ $errors->first('error') }}
            @else
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <header class="page-header">
        <div class="eyebrow">TIME TO RECHARGE</div>

        <h1 class="page-title">Leave request</h1>

        <p class="page-subtitle">
            Make room for life outside work.
        </p>
    </header>

    <div class="leave-content-grid">

        <div class="leave-form-section">

            <!-- Annual leave balance -->

            <section class="balance-card">

                <div class="balance-information">
                    <div class="balance-label">
                        Annual leave available
                    </div>

                    <div class="balance-number">
                        {{ $annualLeaveRemaining ?? 0 }}
                        {{ \Illuminate\Support\Str::plural('day', $annualLeaveRemaining ?? 0) }}
                    </div>

                    <div class="balance-caption">
                        {{ $annualLeaveUsed ?? 0 }} of {{ $annualLeaveAllowance ?? 12 }} days used this year
                    </div>
                </div>

                <div class="balance-renewal">
                    Renews {{ isset($annualLeaveRenewalDate) ? $annualLeaveRenewalDate->format('M j, Y') : 'January 1' }}
                </div>

            </section>

            <!-- Leave request form -->

            <section class="leave-form-panel">

                <div class="form-panel-heading">
                    <h2>Request time off</h2>

                    <p>
                        Complete the details below to send your request for approval.
                    </p>
                </div>

                <form
                    class="leave-form"
                    method="POST"
                    action="{{ route('leave-requests.store') }}"
                >
                    @csrf

                    <div class="form-group">

                        <label class="form-label" for="leave-type">
                            Leave type
                        </label>

                        <select class="form-control" id="leave-type" name="leave_type" required>
                            <option value="Annual Leave" {{ old('leave_type', 'Annual Leave') === 'Annual Leave' ? 'selected' : '' }}>Annual leave</option>
                            <option value="Personal Leave" {{ old('leave_type') === 'Personal Leave' ? 'selected' : '' }}>Personal leave</option>
                            <option value="Sick Leave" {{ old('leave_type') === 'Sick Leave' ? 'selected' : '' }}>Sick leave</option>
                            <option value="Unpaid Leave" {{ old('leave_type') === 'Unpaid Leave' ? 'selected' : '' }}>Unpaid leave</option>
                        </select>

                    </div>

                    <div class="date-fields">

                        <div class="form-group">

                            <label class="form-label" for="start-date">
                                Start date
                            </label>

                            <input
                                class="form-control"
                                type="date"
                                id="start-date"
                                name="start_date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('start_date', request('start_date')) }}"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label class="form-label" for="end-date">
                                End date
                            </label>

                            <input
                                class="form-control"
                                type="date"
                                id="end-date"
                                name="end_date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('end_date') }}"
                                required
                            >

                        </div>

                    </div>

                    <div
                        class="days-info"
                        id="days-info"
                        aria-live="polite"
                    >
                        Select your dates to calculate scheduled working days.
                    </div>

                    <div class="form-group">

                        <label class="form-label" for="leave-reason">
                            Reason for leave
                        </label>

                        <textarea
                            class="reason-input"
                            id="leave-reason"
                            name="reason"
                            maxlength="500"
                            placeholder="Enter your reason for requesting leave..."
                        >{{ old('reason') }}</textarea>

                        <div class="reason-footer">
                            <span>Maximum 500 characters</span>
                            <span id="character-count">0 / 500</span>
                        </div>

                    </div>

                    <p class="approval-note">
                        Your request will be sent to an administrator for review.
                    </p>

                    <button type="submit" class="submit-button">
                        Submit request <span aria-hidden="true">→</span>
                    </button>

                </form>

            </section>

        </div>

        <!-- Recent requests -->

        <section class="leave-history-section">

            <div class="leave-history-panel">

                <div class="recent-heading">

                    <h2>Recent requests</h2>

                    <span class="view-all">
                        Latest 5
                    </span>

                </div>

                <div class="request-list">

                    @forelse ($recentRequests ?? collect() as $leaveRequest)

                        @php
                            $requestStart = \Carbon\Carbon::parse($leaveRequest->start_date)->toDateString();
                            $requestEnd = \Carbon\Carbon::parse($leaveRequest->end_date)->toDateString();

                            $days = count(array_filter(
                                $scheduledWorkDates ?? [],
                                fn ($date) => $date >= $requestStart && $date <= $requestEnd
                            ));
                        @endphp

                        <div class="request-card">

                            <div class="request-information">

                                <div class="request-title">
                                    {{ $leaveRequest->leave_type }}
                                </div>

                                <div class="request-date">
                                    {{ \Carbon\Carbon::parse($leaveRequest->start_date)->format('M j, Y') }}
                                    ·
                                    {{ $days }}
                                    {{ \Illuminate\Support\Str::plural('scheduled day', $days) }}
                                </div>

                            </div>

                            <span class="request-status">
                                {{ $leaveRequest->status }}
                            </span>

                        </div>

                    @empty

                        <div class="empty-requests">

                            <div class="empty-requests-icon" aria-hidden="true">
                                ◷
                            </div>

                            <div class="empty-requests-title">
                                No leave requests yet
                            </div>

                            <div class="empty-requests-text">
                                Submitted requests will appear here.
                            </div>

                        </div>

                    @endforelse

                </div>

                <div class="history-footer">
                    <span class="history-footer-mark">✓</span>
                    Your submitted requests are listed here.
                </div>

            </div>

        </section>

    </div>

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const reasonInput = document.getElementById('leave-reason');
        const characterCount = document.getElementById('character-count');

        const leaveType = document.getElementById('leave-type');
        const startDate = document.getElementById('start-date');
        const endDate = document.getElementById('end-date');
        const daysInfo = document.getElementById('days-info');

        const scheduledWorkDates = @json($scheduledWorkDates ?? []);

        const annualLeaveRemaining = {{ (int) ($annualLeaveRemaining ?? 0) }};
        const currentYear = {{ now()->year }};

        // Character counter

        function updateCharacterCount() {
            if (!reasonInput || !characterCount) {
                return;
            }

            characterCount.textContent = `${reasonInput.value.length} / 500`;
        }

        if (reasonInput && characterCount) {
            updateCharacterCount();

            reasonInput.addEventListener('input', updateCharacterCount);
        }

        // Keep the end date from being earlier than the start date.

        function updateEndDateMinimum() {
            if (!startDate || !endDate) {
                return;
            }

            endDate.min = startDate.value || endDate.min;

            if (endDate.value && startDate.value && endDate.value < startDate.value) {
                endDate.value = '';
            }
        }

        // Calculate scheduled working days from published shift assignments.

        function updateWorkingDays() {
            if (!startDate.value || !endDate.value) {
                daysInfo.textContent = 'Select your dates to calculate scheduled working days.';
                return;
            }

            if (endDate.value < startDate.value) {
                daysInfo.textContent = 'End date must be on or after the start date.';
                return;
            }

            const requestedDates = scheduledWorkDates.filter(function (date) {
                return date >= startDate.value && date <= endDate.value;
            });

            const requestedDays = requestedDates.length;

            if (requestedDays === 0) {
                daysInfo.textContent = 'No scheduled working days found in the selected date range.';
                return;
            }

            const isAnnualLeave = leaveType.value === 'Annual Leave';

            if (!isAnnualLeave) {
                daysInfo.textContent =
                    `${requestedDays} scheduled ${requestedDays === 1 ? 'working day' : 'working days'}.`;

                return;
            }

            const startYear = Number(startDate.value.substring(0, 4));
            const endYear = Number(endDate.value.substring(0, 4));

            if (startYear !== endYear || startYear !== currentYear) {
                daysInfo.textContent =
                    `${requestedDays} scheduled ${requestedDays === 1 ? 'working day' : 'working days'}. Annual allowance is checked separately for each year.`;

                return;
            }

            const remainingAfterRequest = Math.max(
                0,
                annualLeaveRemaining - requestedDays
            );

            daysInfo.textContent =
                `${requestedDays} scheduled ${requestedDays === 1 ? 'working day' : 'working days'} · ${remainingAfterRequest} ${remainingAfterRequest === 1 ? 'day' : 'days'} remaining after request`;
        }

        startDate.addEventListener('change', function () {
            updateEndDateMinimum();
            updateWorkingDays();
        });

        endDate.addEventListener('change', updateWorkingDays);
        leaveType.addEventListener('change', updateWorkingDays);

        updateEndDateMinimum();
        updateWorkingDays();
    });
</script>

@endsection
