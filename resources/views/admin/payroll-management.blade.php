
@extends('layouts.app')

@section('title', 'Payroll Management')

@section('content')

@include('partials.navbar-admin', ['activePage' => 'payroll'])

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

    .payroll-container {
        width: 100%;
        min-width: 0;
        margin: 0;
        padding: clamp(22px, 3vw, 44px) clamp(18px, 3vw, 55px);
    }

    .payroll-header {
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

    .payroll-title {
        margin: 0;
        font-size: clamp(27px, 2.3vw, 36px);
        font-weight: 650;
        line-height: 1.2;
        color: var(--color-text);
    }

    .payroll-description {
        margin: 8px 0 0;
        font-size: 14px;
        color: var(--color-muted);
    }

    .payroll-period-label {
        padding: 10px 14px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-muted);
        font-size: 12px;
        font-weight: 500;
    }

    /* Month selector */

    .month-selector {
        width: 100%;
        max-width: 300px;
        min-height: 48px;
        margin-top: 25px;
        padding: 0 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 11px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        color: var(--color-text);
        cursor: pointer;
    }

    .month-selector:hover {
        border-color: var(--color-primary);
    }

    .month-selector input {
        width: 100%;
        min-width: 0;
        border: none;
        outline: none;
        background: transparent;
        color: var(--color-text);
        font: inherit;
        cursor: pointer;
    }

    /* Payroll summary */

    .payroll-summary {
        position: relative;
        overflow: hidden;
        margin-top: 20px;
        padding: 25px 28px;
        min-height: 155px;
        background: var(--color-primary);
        border-radius: 19px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .payroll-summary::after {
        content: '';
        position: absolute;
        width: 210px;
        height: 210px;
        right: -55px;
        top: -105px;
        border: 1px solid rgba(255, 255, 255, .12);
        border-radius: 50%;
        box-shadow: 0 0 0 24px rgba(255, 255, 255, .035),
                    0 0 0 48px rgba(255, 255, 255, .025);
        pointer-events: none;
    }

    .summary-label {
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .5px;
        color: var(--color-background);
        opacity: .85;
    }

    .summary-amount {
        display: block;
        margin-top: 9px;
        font-size: clamp(32px, 3.5vw, 43px);
        font-weight: 650;
        line-height: 1.15;
        color: var(--color-background);
        font-variant-numeric: tabular-nums;
    }

    .summary-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 18px;
        font-size: 12px;
        font-weight: 500;
        color: var(--color-background);
    }

    .summary-status {
        color: var(--color-background);
        opacity: .85;
        font-weight: 400;
    }

    /* Payroll workspace */

    .payroll-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(320px, .9fr);
        gap: 22px;
        align-items: start;
        margin-top: 32px;
    }

    .payroll-column {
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
        font-size: 11px;
        font-weight: 600;
        color: var(--color-primary);
        background: var(--color-surface-alt);
        padding: 6px 10px;
        border-radius: 20px;
        white-space: nowrap;
    }

    /* Employee payroll list */

    .payroll-list {
        max-height: 520px;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 5px 13px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        scrollbar-width: thin;
        scrollbar-color: var(--color-muted) transparent;
    }

    .payroll-list::-webkit-scrollbar {
        width: 7px;
    }

    .payroll-list::-webkit-scrollbar-track {
        background: transparent;
    }

    .payroll-list::-webkit-scrollbar-thumb {
        background: var(--color-border);
        border-radius: 10px;
    }

    .payroll-list::-webkit-scrollbar-thumb:hover {
        background: var(--color-muted);
    }

    .payroll-row {
        min-height: 68px;
        padding: 11px 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid var(--color-border);
        border-radius: 9px;
        gap: 12px;
        text-decoration: none;
        color: inherit;
        transition: background .2s ease;
    }

    .payroll-row:last-child {
        border-bottom: none;
    }

    .payroll-row:hover {
        background: var(--color-surface-alt);
    }

    .payroll-row.selected {
        background: var(--color-surface-alt);
        border-bottom-color: transparent;
    }

    .employee-info {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }

    .employee-avatar {
        width: 37px;
        height: 37px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
    }

    .selected .employee-avatar {
        background: var(--color-primary);
        color: var(--color-background);
    }

    .employee-name {
        font-size: 13px;
        font-weight: 650;
        color: var(--color-text);
    }

    .employee-id {
        margin-top: 4px;
        font-size: 10px;
        color: var(--color-muted);
    }

    .payroll-row-right {
        text-align: right;
        flex-shrink: 0;
    }

    .employee-amount {
        font-size: 13px;
        font-weight: 650;
        color: var(--color-text);
        font-variant-numeric: tabular-nums;
    }

    .employee-status {
        display: block;
        margin-top: 4px;
        font-size: 10px;
        font-weight: 600;
        color: var(--color-primary);
    }

    .employee-status.pending {
        color: #C58A4F;
    }

    .employee-status.unavailable {
        color: #B65B5B;
    }

    /* Payroll details */

    .payroll-details {
        padding: 22px 23px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
    }

    .details-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 22px;
    }

    .details-title {
        margin: 0;
        font-size: 16px;
        font-weight: 650;
        color: var(--color-text);
    }

    .details-period {
        font-size: 10px;
        font-weight: 600;
        color: var(--color-primary);
        background: var(--color-surface-alt);
        border-radius: 20px;
        padding: 6px 9px;
        white-space: nowrap;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 15px;
        font-size: 12px;
        color: var(--color-muted);
    }

    .detail-amount {
        color: var(--color-text);
        font-weight: 600;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .total-divider {
        height: 1px;
        margin: 17px 0;
        background: var(--color-border);
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        font-size: 14px;
        font-weight: 650;
        color: var(--color-text);
    }

    .total-amount {
        color: var(--color-primary);
        font-size: 18px;
        font-variant-numeric: tabular-nums;
    }

    .calculation-warning {
        margin-top: 15px;
        padding: 11px 12px;
        border-radius: 9px;
        background: var(--color-surface-alt);
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    /* Action buttons */

    .payroll-actions {
        display: flex;
        flex-direction: column;
        gap: 11px;
        margin-top: 16px;
    }

    .month-form {
        width: 100%;
        max-width: 300px;
    }

    .month-form .month-selector {
        margin-top: 0;
    }

    /* Desktop: generate and process sit side by side to keep the page within the window */
    @media (min-width: 1100px) {
        .payroll-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .payroll-actions > :last-child:nth-child(odd) {
            grid-column: 1 / -1;
        }

        .payroll-actions form,
        .payroll-actions a {
            min-width: 0;
        }

        /* Long teams: the list scrolls inside its card so the page itself
           still fits the window. */
        .payroll-list {
            max-height: max(260px, calc(100vh - 450px));
            max-height: max(260px, calc(100dvh - 450px));
        }
    }

    .action-button {
        width: 100%;
        min-height: 46px;
        border-radius: 11px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
        transition: background .2s ease, border-color .2s ease;
    }

    .generate-button {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        color: var(--color-text);
    }

    .process-button {
        background: var(--color-primary);
        border: 1px solid var(--color-primary);
        color: var(--color-background);
    }

    .payslip-button {
        display: flex;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 12px 15px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-primary);
        color: var(--color-primary);
        text-decoration: none;
    }

    .generate-button:hover {
        background: var(--color-surface-alt);
    }

    .process-button:hover {
        background: var(--color-primary-dark);
        border-color: var(--color-primary-dark);
    }

    .payslip-button:hover {
        background: var(--color-primary);
        color: var(--color-background);
    }

    .action-button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .payroll-message {
        margin-top: 16px;
        padding: 12px 14px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-text);
        font-size: 12px;
    }

    .empty-payroll {
        padding: 25px 15px;
        text-align: center;
        color: var(--color-muted);
        font-size: 13px;
    }

    /* Responsive layout */

    @media (max-width: 950px) {
        .payroll-workspace {
            grid-template-columns: minmax(0, 1fr);
            gap: 25px;
        }

        .payroll-period-label {
            display: none;
        }
    }

    @media (max-width: 600px) {
        .payroll-container {
            padding: 22px 17px 30px;
        }

        .payroll-title {
            font-size: 27px;
        }

        .payroll-description {
            font-size: 12px;
        }

        .month-selector {
            max-width: none;
            margin-top: 22px;
        }

        .payroll-summary {
            min-height: 130px;
            padding: 18px;
            border-radius: 15px;
            margin-top: 14px;
        }

        .summary-label {
            font-size: 10px;
        }

        .summary-amount {
            font-size: 32px;
        }

        .summary-footer {
            font-size: 10px;
            margin-top: 14px;
        }

        .payroll-workspace {
            margin-top: 25px;
        }

        .section-heading h2 {
            font-size: 16px;
        }

        .payroll-list {
            max-height: 420px;
            padding: 4px 8px;
            border-radius: 14px;
        }

        .payroll-row {
            min-height: 62px;
            padding: 9px 8px;
        }

        .employee-avatar {
            width: 33px;
            height: 33px;
            font-size: 10px;
        }

        .employee-info {
            gap: 8px;
        }

        .employee-name {
            font-size: 12px;
        }

        .employee-id {
            font-size: 9px;
        }

        .employee-amount {
            font-size: 12px;
        }

        .employee-status {
            font-size: 9px;
        }

        .payroll-details {
            padding: 18px;
            border-radius: 14px;
        }

        .details-title {
            font-size: 14px;
        }

        .detail-row {
            font-size: 11px;
        }

        .total-row {
            font-size: 13px;
        }

        .total-amount {
            font-size: 16px;
        }
    }

    @media (max-width: 360px) {
        .payroll-container {
            padding-left: 13px;
            padding-right: 13px;
        }

        .summary-amount {
            font-size: 28px;
        }

        .summary-footer {
            font-size: 9px;
        }

        .payroll-row {
            gap: 7px;
        }

        .employee-info {
            gap: 6px;
        }

        .employee-name {
            font-size: 11px;
        }

        .employee-amount {
            font-size: 11px;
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

    /* Shorter laptop screens: compact summary and breakdown so the page fits */
    @media (min-width: 1100px) and (max-height: 860px) {
        .payroll-container {
            padding-top: 22px;
            padding-bottom: 20px;
        }

        .payroll-summary {
            min-height: 0;
            margin-top: 14px;
            padding: 16px 24px;
        }

        .summary-amount {
            margin-top: 4px;
            font-size: 32px;
        }

        .summary-footer {
            margin-top: 8px;
        }

        .payroll-workspace {
            margin-top: 20px;
        }

        .section-heading {
            margin-bottom: 10px;
        }

        .payroll-details {
            padding: 16px 20px;
        }

        .details-header {
            margin-bottom: 14px;
        }

        .detail-row {
            margin-bottom: 10px;
        }

        .calculation-warning {
            margin-top: 10px;
            padding: 9px 12px;
        }

        .payroll-actions {
            gap: 8px;
        }

        .action-button {
            min-height: 42px;
        }

        .payroll-list {
            max-height: max(220px, calc(100vh - 360px));
            max-height: max(220px, calc(100dvh - 360px));
        }
    }
</style>

<main class="payroll-container">

    <!-- Page heading -->

    <header class="payroll-header">
        <div>
            <div class="workspace-label">TEAM PAYROLL</div>

            <h1 class="payroll-title">Payroll management</h1>

            <p class="payroll-description">
                Review, generate and process monthly pay.
            </p>
        </div>

        <!-- Payroll month selector -->

        <form method="GET" action="{{ route('admin.payroll') }}" class="month-form">
            <label class="month-selector">
                <input
                    type="month"
                    name="month"
                    value="{{ $month }}"
                    max="{{ now()->format('Y-m') }}"
                    onchange="this.form.submit()"
                    aria-label="Select payroll month"
                >
            </label>
        </form>
    </header>

    <!-- Payroll summary -->

    <section class="payroll-summary">

        <div>
            <div class="summary-label">TOTAL NET PAYROLL</div>

            <span class="summary-amount">
                ${{ number_format($totalNetPayroll, 2) }}
            </span>
        </div>

        <div class="summary-footer">
            <span>{{ $employeeCount }} employees</span>

            <span class="summary-status">
                {{ $processedCount }} processed ·
                {{ $pendingCount }} pending
                @if($notGeneratedCount > 0)
                    · {{ $notGeneratedCount }} not generated
                @endif
                @if($unavailableCount > 0)
                    · {{ $unavailableCount }} unavailable
                @endif
            </span>
        </div>

    </section>

    <!-- Success and error messages -->

    @if(session('success'))
        <div class="payroll-message">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="payroll-message">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="payroll-message">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Payroll workspace -->

    <div class="payroll-workspace">

        <!-- Employee payroll -->

        <section class="payroll-column">

            <div class="section-heading">
                <h2>Employee payroll</h2>
                <span class="section-count">
                    {{ $employeeCount }} employees
                </span>
            </div>

            <div class="payroll-list">

                @forelse($employeePayrolls as $employeePayroll)

                    @php
                        $nameParts = preg_split(
                            '/\s+/',
                            trim($employeePayroll->employee_name)
                        );

                        $initials = '';

                        foreach (array_slice($nameParts, 0, 2) as $part) {
                            $initials .= strtoupper(substr($part, 0, 1));
                        }

                        $isSelected = $selectedPayroll
                            && $selectedPayroll->employee_id == $employeePayroll->employee_id;
                    @endphp

                    <a
                        href="{{ route('admin.payroll', [
                            'month' => $month,
                            'employee_id' => $employeePayroll->employee_id
                        ]) }}"
                        class="payroll-row {{ $isSelected ? 'selected' : '' }}"
                    >

                        <div class="employee-info">
                            <div class="employee-avatar">
                                @if ($employeePayroll->photo_url)
                                    <img src="{{ $employeePayroll->photo_url }}" alt="" loading="lazy">
                                @else
                                    {{ $initials }}
                                @endif
                            </div>

                            <div>
                                <div class="employee-name">
                                    {{ $employeePayroll->employee_name }}
                                </div>

                                <div class="employee-id">
                                    EMP-{{ str_pad($employeePayroll->employee_id, 3, '0', STR_PAD_LEFT) }}
                                </div>
                            </div>
                        </div>

                        <div class="payroll-row-right">
                            <div class="employee-amount">
                                ${{ number_format($employeePayroll->net_pay, 2) }}
                            </div>

                            <span class="employee-status
                                {{ $employeePayroll->status === 'Pending' ? 'pending' : '' }}
                                {{ $employeePayroll->status === 'Unavailable' ? 'unavailable' : '' }}">
                                {{ $employeePayroll->status }}
                                @if($isSelected)
                                    ⌃
                                @else
                                    ›
                                @endif
                            </span>
                        </div>

                    </a>

                @empty

                    <div class="empty-payroll">
                        No employees were found.
                    </div>

                @endforelse

            </div>

        </section>

        <!-- Selected employee payroll details -->

        <section class="payroll-column">

            <div class="section-heading">
                <h2>Payroll breakdown</h2>
                <span class="section-count">Selected employee</span>
            </div>

            @if($selectedPayroll)

                <div class="payroll-details">

                    <div class="details-header">
                        <h3 class="details-title">
                            {{ $selectedPayroll->employee_name }}
                        </h3>

                        <span class="details-period">
                            {{ $monthDate->format('F Y') }}
                        </span>
                    </div>

                    <div class="detail-row">
                        <span>
                            Regular · {{ number_format($selectedPayroll->regular_hours, 2) }} hours
                        </span>

                        <span class="detail-amount">
                            ${{ number_format(
                                $selectedPayroll->gross_pay - $selectedPayroll->deductions,
                                2
                            ) }}
                        </span>
                    </div>

                    <div class="detail-row">
                        <span>
                            Overtime · {{ number_format($selectedPayroll->overtime_hours, 2) }} hours
                        </span>

                        <span class="detail-amount">
                            Included in gross pay
                        </span>
                    </div>

                    <div class="detail-row">
                        <span>Deductions</span>

                        <span class="detail-amount">
                            −${{ number_format($selectedPayroll->deductions, 2) }}
                        </span>
                    </div>

                    <div class="total-divider"></div>

                    <div class="detail-row">
                        <span>Gross pay</span>

                        <span class="detail-amount">
                            ${{ number_format($selectedPayroll->gross_pay, 2) }}
                        </span>
                    </div>

                    <div class="total-row">
                        <span>Net pay</span>

                        <span class="total-amount">
                            ${{ number_format($selectedPayroll->net_pay, 2) }}
                        </span>
                    </div>

                    @if($selectedPayroll->calculation_error)
                        <div class="calculation-warning">
                            Payroll cannot currently be calculated for this employee.
                            Check that their pay rate or salary is configured correctly.
                        </div>
                    @elseif(!$selectedPayroll->is_generated)
                        <div class="calculation-warning">
                            This is a payroll preview. A payroll record has not been generated yet.
                        </div>
                    @elseif($selectedPayroll->is_processed)
                        <div class="calculation-warning">
                            This payroll has already been processed.
                        </div>
                    @else
                        <div class="calculation-warning">
                            This payroll has been generated but has not yet been processed.
                        </div>
                    @endif

                </div>

            @else

                <div class="payroll-details">
                    <div class="empty-payroll">
                        Select an employee to view their payroll breakdown.
                    </div>
                </div>

            @endif

            <!-- Payroll actions -->

            <section class="payroll-actions">

                @if($employeeCount > 0)

                    <!-- Generate payroll for all employees -->

                    <form
                        method="POST"
                        action="{{ route('admin.payroll.generate', ['month' => $month]) }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="action-button generate-button"
                            @if($notGeneratedCount === 0) disabled @endif
                        >
                            Generate payroll
                        </button>
                    </form>

                    <!-- Process all pending payroll records -->

                    <form
                        method="POST"
                        action="{{ route('admin.payroll.process', ['month' => $month]) }}"
                        onsubmit="return confirm('Are you sure you want to process all pending payroll records for {{ $monthDate->format('F Y') }}? Processed payroll cannot be edited through this workflow.');"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="action-button process-button"
                            @if($pendingCount === 0) disabled @endif
                        >
                            Process payroll · {{ $pendingCount }} pending
                        </button>
                    </form>

                    <!-- Download payslip for the selected employee -->

                    @if($selectedPayroll && $selectedPayroll->is_processed && !empty($selectedPayroll->payroll_id))

                        <a
                            href="{{ route('admin.payroll.payslip', $selectedPayroll->payroll_id) }}"
                            class="action-button payslip-button"
                        >
                            Download Payslip
                        </a>

                    @else

                        <button
                            type="button"
                            class="action-button payslip-button"
                            disabled
                        >
                            Download Payslip · Process payroll first
                        </button>

                    @endif

                @else

                    <button
                        type="button"
                        class="action-button generate-button"
                        disabled
                    >
                        No employees available
                    </button>

                @endif

            </section>

        </section>

    </div>

</main>

@endsection
