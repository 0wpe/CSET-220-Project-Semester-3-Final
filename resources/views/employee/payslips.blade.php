
@extends('layouts.app')

@section('title', 'Your Payslips | Tempo HR')

@section('content')

@include('partials.navbar', ['activePage' => 'payslips'])

<style>
    .payslip-page {
        width: 100%;
        min-width: 0;
        margin: 0;
        padding: clamp(22px, 2.5vw, 42px) clamp(18px, 3vw, 55px);
        color: var(--color-text);
        font-family: 'Inter', Arial, sans-serif;
    }

    .page-header {
        margin-bottom: clamp(24px, 3vw, 34px);
    }

    .eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.1px;
        margin-bottom: 9px;
    }

    .eyebrow::before {
        content: '';
        width: 7px;
        height: 7px;
        background: var(--color-primary);
        border-radius: 50%;
    }

    .page-title {
        color: var(--color-text);
        font-size: clamp(27px, 2.5vw, 38px);
        font-weight: 700;
        letter-spacing: -1.2px;
        line-height: 1.2;
        margin: 0 0 7px;
    }

    .page-subtitle {
        color: var(--color-muted);
        font-size: clamp(13px, 1vw, 15px);
        margin: 0;
    }

    .payslip-content-grid {
        display: block;
        width: min(100%, 980px);
    }

    .payslip-summary-column,
    .payslip-history-column {
        min-width: 0;
        width: 100%;
    }

    .history-section { min-width: 0; }

    .section-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 16px;
    }

    .section-title {
        color: var(--color-text);
        font-size: clamp(18px, 1.5vw, 22px);
        font-weight: 700;
        letter-spacing: -.3px;
        margin: 0;
    }

    .payslip-month-select {
        width: min(100%, 280px);
        min-height: 44px;
        padding: 0 13px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-surface);
        color: var(--color-text);
        color-scheme: inherit;
        font: 600 12px 'Inter', Arial, sans-serif;
        cursor: pointer;
    }
    .payslip-month-select option { background: var(--color-surface); color: var(--color-text); }
    .payslip-record[hidden] { display: none !important; }

    .payslip-card {
        padding: clamp(19px, 2vw, 26px);
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 18px;
        box-shadow: 0 4px 16px var(--color-shadow);
    }

    .payslip-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .payslip-month {
        color: var(--color-text);
        font-size: 18px;
        font-weight: 700;
        margin: 0;
    }

    .paid-badge {
        padding: 6px 11px;
        background: var(--color-surface-alt);
        border-radius: 20px;
        color: var(--color-primary);
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
    }

    .employee-name {
        color: var(--color-muted);
        font-size: 12px;
        margin-top: 9px;
    }

    .period-label {
        color: var(--color-muted);
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.7px;
        text-transform: uppercase;
        margin-top: 24px;
        margin-bottom: 6px;
    }

    .period-date {
        color: var(--color-text);
        font-size: 13px;
        font-weight: 600;
    }

    .payslip-divider {
        height: 1px;
        background: var(--color-border);
        margin: 17px 0;
    }

    .earning-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin: 17px 0;
        color: var(--color-muted);
        font-size: 12px;
    }

    .earning-amount {
        color: var(--color-text);
        font-weight: 600;
        white-space: nowrap;
    }

    .net-pay-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        color: var(--color-text);
        font-size: 16px;
        font-weight: 700;
    }

    .net-pay-amount {
        color: var(--color-primary);
        white-space: nowrap;
    }

    .download-button {
        width: 100%;
        min-height: 47px;
        margin-top: 22px;
        padding: 12px 16px;
        background: var(--color-primary);
        border: none;
        border-radius: 12px;
        color: var(--color-background);
        font-family: inherit;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s, transform 0.2s;
    }

    .download-button:hover {
        background: var(--color-primary-dark);
        transform: translateY(-1px);
    }

    /* Empty state */

    .empty-state {
        padding: clamp(35px, 5vw, 65px) 20px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 18px;
        color: var(--color-muted);
        font-size: 14px;
        text-align: center;
        box-shadow: 0 4px 16px var(--color-shadow);
    }

    /* Responsive layout */

    @media (max-width: 1099px) {
        .payslip-content-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .payslip-content-grid { width: 100%; }

    }

    @media (max-width: 767px) {
        .payslip-page {
            padding: 23px 18px 35px;
        }

        .page-header {
            margin-bottom: 22px;
        }

        .payslip-content-grid {
            gap: 22px;
        }

        .history-section {
            margin-top: 0;
        }

        .payslip-card {
            padding: 19px;
        }

    }

    @media (max-width: 400px) {
        .payslip-page {
            padding-left: 14px;
            padding-right: 14px;
        }

        .payslip-card {
            padding: 15px;
        }

        .payslip-month {
            font-size: 16px;
        }

        .earning-row {
            font-size: 11px;
        }

        .net-pay-row {
            font-size: 14px;
        }
    }

    @media (min-width: 1500px) {
        .payslip-card {
            padding: 28px;
        }

    }
</style>

<main class="payslip-page">

    <header class="page-header">

        <div class="eyebrow">
            MY PAY
        </div>

        <h1 class="page-title">
            Your payslips
        </h1>

        <p class="page-subtitle">
            Your earnings, clearly broken down.
        </p>

    </header>

    @if($payrolls->isNotEmpty())

        @php $payrolls = $payrolls->values(); @endphp

        <section class="history-section payslip-history-column">
            <div class="section-heading">
                <div>
                    <div class="eyebrow">PAYROLL RECORDS</div>
                    <h2 class="section-title">Your payslip</h2>
                </div>

                @if($payrolls->count() > 1)
                    <select class="payslip-month-select" id="payslipMonthSelect" aria-label="Select payslip month">
                        @foreach($payrolls as $payslipOption)
                            <option value="{{ $payslipOption->payroll_id }}" {{ $loop->first ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::parse($payslipOption->payroll_month)->format('F Y') }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <span class="section-year">{{ \Carbon\Carbon::parse($payrolls->first()->payroll_month)->format('Y') }}</span>
                @endif
            </div>

            @foreach($payrolls as $payslip)
                @php $month = \Carbon\Carbon::parse($payslip->payroll_month); @endphp
                <article class="payslip-card payslip-record" data-payslip-id="{{ $payslip->payroll_id }}" {{ !$loop->first ? 'hidden' : '' }}>
                    <div class="payslip-header">
                        <h3 class="payslip-month">{{ $month->format('F Y') }}</h3>
                        <span class="paid-badge">Processed</span>
                    </div>

                    <div class="employee-name">
                        {{ $employee->user->first_name }} {{ $employee->user->last_name }}
                        · EMP-{{ str_pad($employee->employee_id, 3, '0', STR_PAD_LEFT) }}
                    </div>

                    <div class="period-label">Pay period</div>
                    <div class="period-date">
                        {{ $month->copy()->startOfMonth()->format('M j') }} – {{ $month->copy()->endOfMonth()->format('M j, Y') }}
                    </div>

                    <div class="payslip-divider"></div>
                    <div class="earning-row"><span>Regular hours</span><span class="earning-amount">{{ number_format($payslip->regular_hours ?? 0, 2) }} h</span></div>
                    <div class="earning-row"><span>Overtime hours</span><span class="earning-amount">{{ number_format($payslip->overtime_hours ?? 0, 2) }} h</span></div>
                    <div class="earning-row"><span>Gross earnings</span><span class="earning-amount">${{ number_format($payslip->gross_pay, 2) }}</span></div>
                    <div class="earning-row"><span>Deductions</span><span class="earning-amount">-${{ number_format($payslip->deductions, 2) }}</span></div>
                    <div class="payslip-divider"></div>
                    <div class="net-pay-row"><span>Net pay</span><span class="net-pay-amount">${{ number_format($payslip->net_pay, 2) }}</span></div>

                    <a href="{{ route('employee.payslips.download', $payslip->payroll_id) }}" class="download-button">Download PDF</a>
                </article>
            @endforeach
        </section>

    @else

        <section class="empty-state">
            You don't have any processed payslips yet.
        </section>

    @endif

</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const monthSelect = document.getElementById('payslipMonthSelect');
        if (!monthSelect) return;

        const payslipCards = document.querySelectorAll('.payslip-record[data-payslip-id]');
        const showSelectedPayslip = () => {
            payslipCards.forEach(card => {
                card.hidden = card.dataset.payslipId !== monthSelect.value;
            });
        };

        monthSelect.addEventListener('change', showSelectedPayslip);
        showSelectedPayslip();
    });
</script>

@endsection
