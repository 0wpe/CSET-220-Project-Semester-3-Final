@extends('layouts.app')

@section('title', 'Schedule Management')

@section('content')
@include('partials.navbar-admin', ['activePage' => 'schedule'])

@php
    $isDraft = $selectedSchedule && $selectedSchedule->status === 'Draft';
    $isPublished = $selectedSchedule && $selectedSchedule->status === 'Published';
    $dayPeopleCount = $shifts->flatMap(fn ($shift) => $shift->assignments->pluck('employee_id'))->unique()->count();
    $firstDayOfWeek = $monthDate->copy()->startOfMonth()->dayOfWeek;
    $scheduleUrl = url('/admin/schedule-management');
    $formatTime = fn ($time) => \Carbon\Carbon::parse($time)->format('g:i A');
    $personName = fn ($user) => $user ? trim($user->first_name . ' ' . $user->last_name) : 'Unknown employee';
@endphp

<style>
    .schedule-page {
        width: 100%;
        min-width: 0;
        max-width: 1800px;
        margin: 0 auto;
        padding: 22px 16px 32px;
    }

    /* Heading */

    .schedule-heading {
        display: flex;
        flex-direction: column;
        gap: 14px;
        margin-bottom: 18px;
    }

    .eyebrow {
        margin-bottom: 6px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .8px;
    }

    .page-title {
        margin: 0;
        font-size: clamp(25px, 2.3vw, 34px);
        font-weight: 650;
        line-height: 1.2;
    }

    .page-subtitle {
        margin: 6px 0 0;
        color: var(--color-muted);
        font-size: 13px;
    }

    .heading-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .heading-actions form {
        margin: 0;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-height: 34px;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 650;
        white-space: nowrap;
    }

    .status-pill::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-pill.draft {
        background: rgba(197, 138, 79, .16);
        color: #B7772F;
    }

    .status-pill.published {
        background: var(--color-surface-alt);
        color: var(--color-primary);
    }

    .status-pill.none {
        background: var(--color-surface);
        border: 1px dashed var(--color-border);
        color: var(--color-muted);
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 40px;
        padding: 8px 15px;
        border: 1px solid var(--color-border);
        border-radius: 9px;
        background: var(--color-surface);
        color: var(--color-primary);
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        white-space: nowrap;
        transition: background .15s ease, border-color .15s ease;
    }

    .btn:hover {
        border-color: var(--color-primary);
        background: var(--color-surface-alt);
    }

    .btn-primary {
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: var(--color-background);
    }

    .btn-primary:hover {
        background: var(--color-primary-dark);
        color: var(--color-background);
    }

    .btn-small {
        min-height: 34px;
        padding: 6px 12px;
        font-size: 12px;
    }

    .history-select {
        min-width: 0;
        height: 40px;
        padding: 0 12px;
        border: 1px solid var(--color-border);
        border-radius: 9px;
        background: var(--color-surface);
        color: var(--color-text);
        font-size: 13px;
        font-weight: 600;
    }

    /* Alerts */

    .alert {
        margin-bottom: 14px;
        padding: 12px 15px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.5;
    }

    .alert-success {
        background: var(--color-surface-alt);
        border-left: 4px solid var(--color-primary);
        color: var(--color-primary);
    }

    .alert-error {
        background: rgba(180, 35, 24, .10);
        border-left: 4px solid #B42318;
        color: #C2412F;
    }

    html[data-theme="dark"] .alert-error {
        color: #F09A92;
    }

    @media (prefers-color-scheme: dark) {
        html[data-theme="auto"] .alert-error {
            color: #F09A92;
        }
    }

    /* Workspace */

    .schedule-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 20px;
        min-width: 0;
    }

    .card {
        min-width: 0;
        padding: 16px;
        border: 1px solid var(--color-border);
        border-radius: 16px;
        background: var(--color-surface);
        box-shadow: 0 3px 12px var(--color-shadow);
    }

    /* Calendar */

    .calendar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }

    .calendar-header h2 {
        margin: 0;
        font-size: 17px;
        font-weight: 650;
    }

    .month-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border: 1px solid var(--color-border);
        border-radius: 9px;
        background: var(--color-background);
        color: var(--color-primary);
        font-size: 20px;
        text-decoration: none;
    }

    .month-btn:hover {
        border-color: var(--color-primary);
        background: var(--color-surface-alt);
    }

    .today-link {
        margin-left: 6px;
        color: var(--color-primary);
        font-size: 12px;
        font-weight: 650;
        text-decoration: none;
    }

    .today-link:hover {
        text-decoration: underline;
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 4px;
    }

    .weekday {
        padding-bottom: 6px;
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 700;
        text-align: center;
    }

    .calendar-day {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        gap: 4px;
        min-width: 0;
        min-height: 50px;
        padding: 6px 3px;
        border: 1px solid transparent;
        border-radius: 9px;
        background: var(--color-background);
        color: var(--color-text);
        text-decoration: none;
        transition: border-color .15s ease, transform .15s ease;
    }

    .calendar-day:hover {
        border-color: var(--color-primary);
    }

    .calendar-day.has-shifts {
        background: var(--color-surface-alt);
    }

    .calendar-day.is-past {
        opacity: .5;
    }

    .calendar-day.is-today {
        border-color: var(--color-primary);
        border-width: 2px;
        padding: 5px 2px;
    }

    .calendar-day.is-selected {
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: var(--color-background);
        opacity: 1;
        box-shadow: 0 4px 10px var(--color-shadow);
    }

    .day-top {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        width: 100%;
        min-width: 0;
    }

    /* On phones, leave shows as a dot instead of a badge. */
    .day-top .day-chip {
        display: none;
    }

    .day-number {
        font-size: 13px;
        font-weight: 650;
        line-height: 1.2;
    }

    .day-markers {
        display: flex;
        gap: 3px;
    }

    .marker {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }

    .marker.shift {
        background: var(--color-primary);
    }

    .marker.leave {
        background: #D9902F;
    }

    .marker.pending {
        border: 1.5px solid #D9902F;
    }

    .calendar-day.is-selected .marker.shift {
        background: var(--color-background);
    }

    .day-details {
        display: none;
        width: 100%;
        flex-direction: column;
        align-items: center;
        gap: 3px;
    }

    .day-chip {
        max-width: 100%;
        padding: 1px 6px;
        overflow: hidden;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 650;
        line-height: 1.6;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .day-chip.shifts {
        background: var(--color-surface);
        color: var(--color-primary);
    }

    .day-people {
        max-width: 100%;
        overflow: hidden;
        color: var(--color-muted);
        font-size: 10px;
        font-weight: 600;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .calendar-day.is-selected .day-people {
        color: var(--color-background);
        opacity: .85;
    }

    .day-chip.leave {
        background: rgba(217, 144, 47, .18);
        color: #A8661A;
    }

    .day-chip.pending {
        border: 1px dashed rgba(217, 144, 47, .7);
        color: #A8661A;
    }

    html[data-theme="dark"] .day-chip.leave,
    html[data-theme="dark"] .day-chip.pending {
        color: #F0B565;
    }

    @media (prefers-color-scheme: dark) {
        html[data-theme="auto"] .day-chip.leave,
        html[data-theme="auto"] .day-chip.pending {
            color: #F0B565;
        }
    }

    .calendar-day.is-selected .day-chip.shifts {
        background: rgba(255, 255, 255, .2);
        color: var(--color-background);
    }

    .calendar-day.is-selected .day-chip.leave,
    .calendar-day.is-selected .day-chip.pending {
        background: rgba(255, 255, 255, .9);
        border-color: transparent;
        color: #8A5212;
    }

    .calendar-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 14px;
        margin-top: 12px;
        color: var(--color-muted);
        font-size: 11px;
    }

    .calendar-legend span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .legend-today {
        width: 12px;
        height: 12px;
        border: 2px solid var(--color-primary);
        border-radius: 4px;
    }

    .legend-past {
        width: 12px;
        height: 12px;
        border-radius: 4px;
        background: var(--color-background);
        border: 1px solid var(--color-border);
        opacity: .6;
    }

    /* Day panel */

    .day-panel {
        min-width: 0;
    }

    .day-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }

    .day-heading h2 {
        margin: 0 0 3px;
        font-size: 19px;
        font-weight: 650;
    }

    .day-heading p {
        margin: 0;
        color: var(--color-muted);
        font-size: 13px;
    }

    .notice {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
        padding: 11px 14px;
        border: 1px solid var(--color-border);
        border-radius: 11px;
        background: var(--color-surface);
        color: var(--color-muted);
        font-size: 13px;
    }

    .notice form {
        margin: 0;
    }

    .section-label {
        margin: 0 0 9px;
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .6px;
        text-transform: uppercase;
    }

    .away-card {
        margin-bottom: 14px;
        padding: 13px 14px;
        border: 1px solid rgba(217, 144, 47, .35);
        border-radius: 12px;
        background: rgba(217, 144, 47, .07);
    }

    .away-card .section-label {
        color: #A8661A;
    }

    html[data-theme="dark"] .away-card .section-label {
        color: #F0B565;
    }

    @media (prefers-color-scheme: dark) {
        html[data-theme="auto"] .away-card .section-label {
            color: #F0B565;
        }
    }

    .chips {
        display: flex;
        flex-wrap: wrap;
        gap: 7px;
    }

    .person-chip {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        max-width: 100%;
        min-height: 30px;
        padding: 4px 6px 4px 11px;
        border: 1px solid var(--color-border);
        border-radius: 999px;
        background: var(--color-surface-alt);
        color: var(--color-text);
        font-size: 12px;
        font-weight: 600;
    }

    .person-chip.static {
        padding-right: 11px;
    }

    .person-chip small {
        color: var(--color-muted);
        font-weight: 500;
    }

    .person-chip.away {
        border-color: rgba(217, 144, 47, .35);
        background: var(--color-surface);
    }

    .person-chip.away.pending {
        border-style: dashed;
    }

    .person-chip form {
        display: inline-flex;
        margin: 0;
    }

    .chip-remove {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        padding: 0;
        border: none;
        border-radius: 50%;
        background: transparent;
        color: var(--color-muted);
        font-size: 15px;
        line-height: 1;
    }

    .chip-remove:hover {
        background: rgba(180, 35, 24, .12);
        color: #B42318;
    }

    /* Shift cards */

    .shift-card {
        margin-bottom: 12px;
        padding: 15px;
        border: 1px solid var(--color-border);
        border-left: 4px solid var(--color-primary);
        border-radius: 12px;
        background: var(--color-surface);
    }

    .shift-card-top {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        justify-content: space-between;
        gap: 6px 12px;
        margin-bottom: 12px;
    }

    .shift-time {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
    }

    .shift-meta {
        color: var(--color-muted);
        font-size: 12px;
    }

    .shift-empty {
        color: var(--color-muted);
        font-size: 12px;
    }

    .time-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 5px;
        min-width: 0;
    }

    .field label {
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 600;
    }

    .field input,
    .field select {
        width: 100%;
        min-width: 0;
        height: 40px;
        padding: 0 10px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-background);
        color: var(--color-text);
        font-size: 13px;
    }

    .field input:focus,
    .field select:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-shadow);
    }

    .field-submit {
        justify-content: flex-end;
    }

    .edit-times {
        margin: -4px 0 12px;
    }

    .edit-times summary {
        display: inline-block;
        color: var(--color-primary);
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
    }

    .edit-times[open] summary {
        margin-bottom: 10px;
    }

    .edit-times form {
        padding-bottom: 12px;
        border-bottom: 1px solid var(--color-border);
    }

    .leave-flag {
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(217, 144, 47, .18);
        color: #A8661A !important;
        font-weight: 650 !important;
    }

    .assign-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px;
        margin-top: 12px;
    }

    .assign-row .field {
        flex: 1 1 200px;
    }

    .shift-footer {
        display: flex;
        justify-content: flex-end;
        margin-top: 10px;
    }

    .text-btn {
        padding: 6px 2px;
        border: none;
        background: transparent;
        color: var(--color-primary);
        font-size: 12px;
        font-weight: 650;
    }

    .text-btn:hover {
        text-decoration: underline;
    }

    .text-btn.danger {
        color: #C4554B;
    }

    .presets {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }

    .preset-btn {
        padding: 5px 10px;
        border: 1px solid var(--color-border);
        border-radius: 999px;
        background: var(--color-background);
        color: var(--color-text);
        font-size: 12px;
        font-weight: 600;
    }

    .preset-btn:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
    }

    .tool-card {
        margin-bottom: 12px;
        padding: 15px;
        border: 1px dashed var(--color-border);
        border-radius: 12px;
        background: var(--color-surface);
    }

    .tool-card h3 {
        margin: 0 0 12px;
        font-size: 14px;
        font-weight: 650;
    }

    .tool-card p {
        margin: -6px 0 12px;
        color: var(--color-muted);
        font-size: 12px;
    }

    .empty-state {
        margin-bottom: 14px;
        padding: 26px 18px;
        border: 1px dashed var(--color-border);
        border-radius: 12px;
        background: var(--color-surface);
        color: var(--color-muted);
        font-size: 13px;
        text-align: center;
    }

    .empty-state strong {
        display: block;
        margin-bottom: 5px;
        color: var(--color-text);
        font-size: 15px;
    }

    .empty-state form {
        margin-top: 14px;
    }

    /* Tablet and up */

    @media (min-width: 600px) {
        .schedule-page {
            padding: 26px 24px 36px;
        }

        .card {
            padding: 20px;
        }

        .calendar-grid {
            gap: 6px;
        }

        .calendar-day {
            min-height: 70px;
            padding: 7px 4px;
        }

        .calendar-day.is-today {
            padding: 6px 3px;
        }

        .day-markers {
            display: none;
        }

        .calendar-day {
            align-items: stretch;
            justify-content: space-between;
            padding: 7px 7px 8px;
        }

        .calendar-day.is-today {
            padding: 6px 6px 7px;
        }

        .day-top {
            justify-content: space-between;
        }

        .day-top {
            gap: 2px;
        }

        .day-top .day-chip {
            display: inline-block;
            flex-shrink: 1;
            min-width: 0;
            padding: 0 4px;
            letter-spacing: -.01em;
        }

        .day-details {
            display: flex;
            align-items: flex-start;
        }

        .time-fields {
            grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
            align-items: end;
        }

        .time-fields.no-submit {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (min-width: 900px) {
        .schedule-heading {
            flex-direction: row;
            align-items: flex-end;
            justify-content: space-between;
        }

        .heading-actions {
            justify-content: flex-end;
        }
    }

    @media (min-width: 1100px) and (max-height: 760px) {
        .day-people {
            display: none;
        }
    }

        /* Desktop: the page fits the window and the day panel scrolls on its own */

    @media (min-width: 1100px) {
        .schedule-page {
            display: flex;
            flex-direction: column;
            height: 100vh;
            height: 100dvh;
            padding: 26px clamp(24px, 3vw, 48px) 24px;
            overflow: hidden;
        }

        .schedule-heading,
        .schedule-page > .alert {
            flex: 0 0 auto;
        }

        .schedule-workspace {
            flex: 1 1 auto;
            grid-template-columns: minmax(440px, 1.1fr) minmax(380px, 1fr);
            align-items: start;
            gap: 24px;
            min-height: 0;
            height: 100%;
        }

        /* The calendar keeps its natural, near-square shape instead of
           stretching to the height of the window. */
        .calendar-card {
            max-height: 100%;
            overflow-y: auto;
        }

        .calendar-day {
            aspect-ratio: 1 / 1;
            min-height: 70px;
        }

        .day-chip {
            padding: 1px 4px;
        }

        .day-panel {
            min-height: 0;
            max-height: 100%;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding-right: 6px;
        }
    }
</style>

<main class="schedule-page">

    <header class="schedule-heading">
        <div>
            <div class="eyebrow">TEAM SCHEDULING</div>
            <h1 class="page-title">Schedule management</h1>
            <p class="page-subtitle">Plan your team’s month, one shift at a time.</p>
        </div>

        <div class="heading-actions">
            @if($isDraft)
                <span class="status-pill draft">Draft · {{ $monthDate->format('M Y') }}</span>

                <form
                    action="{{ route('admin.schedules.publish', $selectedSchedule->schedule_id) }}"
                    method="POST"
                    onsubmit="return confirm('Publish this schedule? Employees will be able to see their shifts.');"
                >
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-primary" type="submit">Publish schedule</button>
                </form>
            @elseif($isPublished)
                <span class="status-pill published">Published · {{ $monthDate->format('M Y') }}</span>

                <form
                    action="{{ route('admin.schedules.reopen', $selectedSchedule->schedule_id) }}"
                    method="POST"
                    onsubmit="return confirm('Reopen this published schedule as a draft so it can be edited?');"
                >
                    @csrf
                    @method('PATCH')
                    <button class="btn" type="submit">Edit schedule</button>
                </form>
            @else
                <span class="status-pill none">No schedule · {{ $monthDate->format('M Y') }}</span>
            @endif

            @if($schedules->isNotEmpty())
                <label class="visually-hidden" for="scheduleHistorySelect">Jump to a monthly schedule</label>
                <select
                    id="scheduleHistorySelect"
                    class="history-select"
                    onchange="if (this.value) { window.location.href = this.value; }"
                >
                    <option value="">Jump to month…</option>
                    @foreach($schedules as $schedule)
                        @php $historyMonth = \Carbon\Carbon::parse($schedule->schedule_month); @endphp
                        <option
                            value="{{ $scheduleUrl }}?month={{ $historyMonth->format('Y-m') }}"
                            @selected($historyMonth->format('Y-m') === $month)
                        >
                            {{ $historyMonth->format('F Y') }} · {{ $schedule->status }} · {{ $schedule->shifts_count }} {{ \Illuminate\Support\Str::plural('shift', $schedule->shifts_count) }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-error" role="alert">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="schedule-workspace">

        <!-- Monthly calendar -->

        <section class="card calendar-card" aria-label="Monthly calendar">

            <div class="calendar-header">
                <a
                    class="month-btn"
                    href="{{ $scheduleUrl }}?month={{ $monthDate->copy()->subMonth()->format('Y-m') }}"
                    aria-label="Previous month"
                >‹</a>

                <h2>
                    {{ $monthDate->format('F Y') }}
                    @if($monthDate->format('Y-m') !== now()->format('Y-m'))
                        <a class="today-link" href="{{ $scheduleUrl }}">Today</a>
                    @endif
                </h2>

                <a
                    class="month-btn"
                    href="{{ $scheduleUrl }}?month={{ $monthDate->copy()->addMonth()->format('Y-m') }}"
                    aria-label="Next month"
                >›</a>
            </div>

            <div class="calendar-grid">
                @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                    <div class="weekday" aria-hidden="true">{{ substr($weekday, 0, 1) }}</div>
                @endforeach

                @for($i = 0; $i < $firstDayOfWeek; $i++)
                    <div aria-hidden="true"></div>
                @endfor

                @foreach($calendarDays as $day)
                    @php
                        $label = \Carbon\Carbon::parse($day['date'])->format('l, F j') . ': '
                            . $day['shiftCount'] . ' ' . \Illuminate\Support\Str::plural('shift', $day['shiftCount'])
                            . ', ' . $day['peopleCount'] . ' scheduled'
                            . ($day['leaveCount'] ? ', ' . $day['leaveCount'] . ' on leave' : '')
                            . ($day['pendingCount'] ? ', ' . $day['pendingCount'] . ' leave pending' : '');
                    @endphp

                    <a
                        href="{{ $scheduleUrl }}?month={{ $month }}&date={{ $day['date'] }}"
                        @class([
                            'calendar-day',
                            'has-shifts' => $day['shiftCount'] > 0,
                            'is-past' => $day['isPast'],
                            'is-today' => $day['isToday'],
                            'is-selected' => $day['date'] === $selectedDate,
                        ])
                        aria-label="{{ $label }}"
                        title="{{ $label }}"
                        @if($day['date'] === $selectedDate) aria-current="date" @endif
                    >
                        <span class="day-top">
                            <span class="day-number">{{ $day['day'] }}</span>
                            @if($day['leaveCount'] > 0)
                                <span class="day-chip leave" aria-hidden="true">{{ $day['leaveCount'] }} off</span>
                            @elseif($day['pendingCount'] > 0)
                                <span class="day-chip pending" aria-hidden="true">{{ $day['pendingCount'] }} req</span>
                            @endif
                        </span>

                        <span class="day-markers" aria-hidden="true">
                            @if($day['shiftCount'] > 0)<span class="marker shift"></span>@endif
                            @if($day['leaveCount'] > 0)<span class="marker leave"></span>@endif
                            @if($day['pendingCount'] > 0)<span class="marker pending"></span>@endif
                        </span>

                        <span class="day-details" aria-hidden="true">
                            @if($day['shiftCount'] > 0)
                                <span class="day-chip shifts">{{ $day['shiftCount'] }} {{ \Illuminate\Support\Str::plural('shift', $day['shiftCount']) }}</span>
                                <span class="day-people">{{ $day['peopleCount'] }} {{ $day['peopleCount'] === 1 ? 'person' : 'people' }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="calendar-legend">
                <span><span class="marker shift"></span> Shifts planned</span>
                <span><span class="marker leave"></span> On leave</span>
                <span><span class="marker pending"></span> Leave requested</span>
                <span><span class="legend-today"></span> Today</span>
                <span><span class="legend-past"></span> Past</span>
            </div>
        </section>

        <!-- Selected day -->

        <section class="day-panel" aria-label="Selected day">

            <div class="day-heading">
                <div>
                    <h2>{{ $selectedDay->format('l, F j') }}</h2>
                    <p>
                        {{ $shifts->count() }} {{ \Illuminate\Support\Str::plural('shift', $shifts->count()) }}
                        · {{ $dayPeopleCount }} {{ $dayPeopleCount === 1 ? 'person' : 'people' }} scheduled
                        @if($leaveToday->isNotEmpty())
                            · {{ $leaveToday->count() }} on leave
                        @endif
                    </p>
                </div>
            </div>

            @if($selectedSchedule && $isPastDay)
                <div class="notice">This day has passed. Its shifts are kept for attendance and payroll and can no longer be changed.</div>
            @elseif($isPublished)
                <div class="notice">
                    <span>This schedule is published. Reopen it to make changes.</span>
                </div>
            @elseif($isDraft)
                <div class="notice">Draft: changes save automatically. Publish when you’re ready for employees to see it.</div>
            @endif

            @if($leaveToday->isNotEmpty() || $pendingToday->isNotEmpty())
                <div class="away-card">
                    <p class="section-label">Away this day</p>
                    <div class="chips">
                        @foreach($leaveToday as $leave)
                            <span class="person-chip static away">
                                {{ $personName($leave->employee?->user) }}
                                <small>{{ $leave->leave_type }} · until {{ $leave->end_date->format('M j') }}</small>
                            </span>
                        @endforeach
                        @foreach($pendingToday as $leave)
                            <span class="person-chip static away pending">
                                {{ $personName($leave->employee?->user) }}
                                <small>{{ $leave->leave_type }} requested</small>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!$selectedSchedule)

                <div class="empty-state">
                    <strong>No schedule for {{ $monthDate->format('F Y') }}</strong>
                    @if($canCreateSchedule)
                        Create a monthly schedule to start adding shifts.

                        <form action="{{ route('admin.schedules.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="schedule_month" value="{{ $month }}">
                            <button class="btn btn-primary" type="submit">+ Create {{ $monthDate->format('F') }} schedule</button>
                        </form>
                    @else
                        This month has already passed, so a schedule can’t be created for it.
                    @endif
                </div>

            @else

                @forelse($shifts as $shift)

                    <article class="shift-card">

                        <div class="shift-card-top">
                            <h3 class="shift-time">{{ $formatTime($shift->start_time) }} – {{ $formatTime($shift->end_time) }}</h3>
                            <span class="shift-meta">
                                {{ $shift->break_minutes }} min break
                                · {{ $shift->assignments->count() }} {{ $shift->assignments->count() === 1 ? 'person' : 'people' }}
                            </span>
                        </div>

                        @if($canEditDay)
                            <details class="edit-times">
                            <summary>Edit times</summary>
                            <form action="{{ route('admin.schedules.shifts.update', $shift->shift_id) }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="time-fields">
                                    <div class="field">
                                        <label for="start-{{ $shift->shift_id }}">Start</label>
                                        <input type="time" id="start-{{ $shift->shift_id }}" name="start_time" value="{{ \Carbon\Carbon::parse($shift->start_time)->format('H:i') }}" required>
                                    </div>
                                    <div class="field">
                                        <label for="end-{{ $shift->shift_id }}">End</label>
                                        <input type="time" id="end-{{ $shift->shift_id }}" name="end_time" value="{{ \Carbon\Carbon::parse($shift->end_time)->format('H:i') }}" required>
                                    </div>
                                    <div class="field">
                                        <label for="break-{{ $shift->shift_id }}">Break (min)</label>
                                        <input type="number" id="break-{{ $shift->shift_id }}" name="break_minutes" min="0" max="720" value="{{ $shift->break_minutes }}" required>
                                    </div>
                                    <div class="field field-submit">
                                        <button class="btn btn-small" type="submit">Save times</button>
                                    </div>
                                </div>
                            </form>
                            </details>
                        @endif

                        <div class="chips">
                            @forelse($shift->assignments as $assignment)
                                @php $assigneeOnLeave = $leaveToday->contains('employee_id', $assignment->employee_id); @endphp
                                <span @class(['person-chip', 'static' => !$canEditDay, 'away' => $assigneeOnLeave])>
                                    {{ $personName($assignment->employee?->user) }}
                                    @if($assigneeOnLeave)
                                        <small class="leave-flag">on leave</small>
                                    @endif

                                    @if($canEditDay)
                                        <form action="{{ route('admin.schedules.assignments.destroy', $assignment->assignment_id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button class="chip-remove" type="submit" aria-label="Remove {{ $personName($assignment->employee?->user) }} from this shift">×</button>
                                        </form>
                                    @endif
                                </span>
                            @empty
                                <span class="shift-empty">No one assigned yet.</span>
                            @endforelse
                        </div>

                        @if($canEditDay)
                            @php $options = $assignmentOptions->get($shift->shift_id, collect()); @endphp

                            @if($options->isNotEmpty())
                                <form action="{{ route('admin.schedules.assignments.store', $shift->shift_id) }}" method="POST" class="assign-row">
                                    @csrf
                                    <div class="field">
                                        <label for="employee-{{ $shift->shift_id }}">Add employee</label>
                                        <select id="employee-{{ $shift->shift_id }}" name="employee_id" required>
                                            <option value="">Select employee</option>
                                            @foreach($options as $option)
                                                <option value="{{ $option['employee']->employee_id }}" @disabled($option['blockedReason'])>
                                                    {{ $personName($option['employee']->user) }}
                                                    @if($option['blockedReason'])
                                                        ({{ $option['blockedReason'] }})
                                                    @elseif($option['note'])
                                                        ({{ $option['note'] }})
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button class="btn btn-small" type="submit">+ Add</button>
                                </form>
                            @endif

                            <div class="shift-footer">
                                <form
                                    action="{{ route('admin.schedules.shifts.destroy', $shift->shift_id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Remove this shift and its assignments?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-btn danger" type="submit">Remove shift</button>
                                </form>
                            </div>
                        @endif

                    </article>

                @empty

                    <div class="empty-state">
                        <strong>No shifts on this day</strong>
                        @if($canEditDay)
                            Add a shift below, or copy a day that’s already planned.
                        @elseif($isPublished && !$isPastDay)
                            Reopen the schedule to add shifts.
                        @endif
                    </div>

                @endforelse

                @if($canEditDay)

                    <div class="tool-card">
                        <h3>Add a shift</h3>

                        <div class="presets" aria-label="Shift presets">
                            <button class="preset-btn" type="button" data-start="08:00" data-end="16:00" data-break="30">Morning 8–4</button>
                            <button class="preset-btn" type="button" data-start="14:00" data-end="22:00" data-break="30">Evening 2–10</button>
                            <button class="preset-btn" type="button" data-start="09:00" data-end="17:00" data-break="60">Office 9–5</button>
                            <button class="preset-btn" type="button" data-start="09:00" data-end="13:00" data-break="0">Half day</button>
                        </div>

                        <form action="{{ route('admin.schedules.shifts.store', $selectedSchedule->schedule_id) }}" method="POST" id="newShiftForm">
                            @csrf
                            <input type="hidden" name="shift_date" value="{{ $selectedDate }}">

                            <div class="time-fields">
                                <div class="field">
                                    <label for="new-start">Start</label>
                                    <input type="time" id="new-start" name="start_time" value="{{ old('start_time') }}" required>
                                </div>
                                <div class="field">
                                    <label for="new-end">End</label>
                                    <input type="time" id="new-end" name="end_time" value="{{ old('end_time') }}" required>
                                </div>
                                <div class="field">
                                    <label for="new-break">Break (min)</label>
                                    <input type="number" id="new-break" name="break_minutes" min="0" max="720" value="{{ old('break_minutes', 0) }}" required>
                                </div>
                                <div class="field field-submit">
                                    <button class="btn btn-primary btn-small" type="submit">+ Add shift</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    @if($shifts->isNotEmpty())
                        <div class="tool-card">
                            <h3>Copy this day</h3>
                            <p>Copies these shifts and people. Anyone on leave or already working then is skipped.</p>

                            <form action="{{ route('admin.schedules.copy-day', $selectedSchedule->schedule_id) }}" method="POST" class="assign-row">
                                @csrf
                                <input type="hidden" name="source_date" value="{{ $selectedDate }}">
                                <div class="field">
                                    <label for="copy-to">Copy to</label>
                                    <select id="copy-to" name="copy_to" required>
                                        <option value="next_day">Next day</option>
                                        <option value="same_weekday">Every {{ $selectedDay->format('l') }} left this month</option>
                                        <option value="weekdays">Every weekday (Mon–Fri) left this month</option>
                                        <option value="every_day">Every day left this month</option>
                                    </select>
                                </div>
                                <button class="btn btn-small" type="submit">Copy</button>
                            </form>
                        </div>
                    @endif

                @endif

            @endif

        </section>
    </div>

</main>

<style>
    .visually-hidden {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
        white-space: nowrap;
    }
</style>

<script>
    document.querySelectorAll('.preset-btn').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('new-start').value = button.dataset.start;
            document.getElementById('new-end').value = button.dataset.end;
            document.getElementById('new-break').value = button.dataset.break;
        });
    });

    // Keep the selected day in view when the panel or page scrolls.
    var selectedDay = document.querySelector('.calendar-day.is-selected');
    if (selectedDay && window.innerWidth < 1100 && new URLSearchParams(location.search).has('date')) {
        document.querySelector('.day-panel').scrollIntoView({ block: 'start' });
    }
</script>
@endsection
