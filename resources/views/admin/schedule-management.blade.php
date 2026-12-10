
@extends('layouts.app')

@section('title', 'Schedule Management')

@section('content')
@include('partials.navbar-admin', ['activePage' => 'schedule'])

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

    .schedule-page {
        width: 100%;
        min-width: 0;
        padding: clamp(22px, 3vw, 44px) clamp(18px, 3vw, 55px);
    }

    /* Page heading */

    .schedule-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        flex-wrap: wrap;
        margin-bottom: 25px;
    }

    .eyebrow {
        margin-bottom: 8px;
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .8px;
    }

    .page-title {
        margin: 0;
        color: var(--color-text);
        font-size: clamp(27px, 2.3vw, 36px);
        font-weight: 650;
        line-height: 1.2;
    }

    .page-subtitle {
        margin: 8px 0 0;
        color: var(--color-muted);
        font-size: 13px;
    }

    .schedule-actions {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 12px;
        margin-bottom: 20px;
        min-width: 0;
    }

    .new-schedule-btn {
        min-height: 42px;
        padding: 10px 17px;
        border: 1px solid var(--color-border);
        border-radius: 9px;
        background: var(--color-surface);
        color: var(--color-primary);
        font-family: inherit;
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
        transition: .2s ease;
    }

    .new-schedule-btn:hover {
        border-color: var(--color-primary);
        background: var(--color-surface-alt);
    }

    .draft-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 13px;
        border: 1px solid var(--color-border);
        border-radius: 20px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 650;
    }

    /* Alerts */

    .alert,
    .alert-validation {
        margin-bottom: 16px;
        padding: 13px 16px;
        border-radius: 10px;
        font-size: 12px;
        line-height: 1.5;
    }

    .alert-success {
        background: var(--color-surface-alt);
        border-left: 4px solid var(--color-primary);
        color: var(--color-primary);
    }

    .alert-error,
    .alert-validation {
        background: rgba(180, 35, 24, .12);
        border-left: 4px solid #B42318;
        color: #E06A62;
    }

    /* Calendar */

    .calendar-card {
        margin-bottom: 30px;
        padding: clamp(17px, 2vw, 27px);
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 17px;
        box-shadow: 0 3px 12px var(--color-shadow);
    }

    .calendar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        margin-bottom: 23px;
    }

    .calendar-header h2 {
        margin: 0;
        color: var(--color-text);
        font-size: 18px;
        font-weight: 650;
        text-align: center;
    }

    .month-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 39px;
        height: 37px;
        flex-shrink: 0;
        border: 1px solid var(--color-border);
        border-radius: 9px;
        background: var(--color-background);
        color: var(--color-primary);
        font-size: 23px;
        text-decoration: none;
        transition: .2s ease;
    }

    .month-btn:hover {
        background: var(--color-surface-alt);
        border-color: var(--color-primary);
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 8px;
    }

    .weekday {
        padding-bottom: 9px;
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 700;
        text-align: center;
    }

    .calendar-day {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-width: 0;
        min-height: 76px;
        padding: 8px 4px;
        border: 1px solid transparent;
        border-radius: 10px;
        background: var(--color-surface-alt);
        color: var(--color-text);
        font-size: 13px;
        font-weight: 650;
        text-decoration: none;
        transition: .15s ease;
    }

    .calendar-day small { color:var(--color-primary); font-size:10px; font-weight:650; text-align:center; line-height:1.25; }
    .calendar-day .day-date { font-size:14px; }
    .calendar-day .day-summary { display:block; }

    .calendar-day.no-shifts { background:var(--color-background); color:var(--color-muted); }
    .calendar-day.no-shifts small { color:var(--color-muted); opacity:.75; }

    .calendar-day.selected {
        border-color: var(--color-primary);
        background: var(--color-primary);
        color: var(--color-background);
        box-shadow: 0 3px 8px var(--color-shadow);
    }

    .calendar-day.selected small {
        color: var(--color-background);
    }

    .calendar-day.empty {
        background: transparent;
        border-color: transparent;
        pointer-events: none;
    }

    .calendar-day:not(.empty):hover {
        border-color: var(--color-primary);
        transform: translateY(-1px);
    }

    .calendar-note {
        margin: 17px 0 0;
        color: var(--color-muted);
        font-size: 11px;
    }

    /* Selected day */

    .selected-day-heading {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 10px;
        margin: 0 0 17px;
    }

    .selected-day-heading h2 {
        margin: 0 0 5px;
        color: var(--color-text);
        font-size: 19px;
        font-weight: 650;
    }

    .selected-day-heading p {
        margin: 0;
        color: var(--color-muted);
        font-size: 12px;
    }

    /* Shift cards */

    .shift-card {
        margin-bottom: 15px;
        padding: clamp(17px, 2vw, 25px);
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 15px;
        box-shadow: 0 2px 8px var(--color-shadow);
    }

    .shift-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--color-border);
    }

    .shift-card-header h3 { margin:0; color:var(--color-text); font-size:16px; font-weight:700; }
    .shift-card-header { align-items:flex-start; }

    .employee-count {
        color: var(--color-muted);
        font-size: 11px;
        white-space: nowrap;
    }

    .time-fields {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    .field-group {
        min-width: 0;
    }

    .field-group label {
        display: block;
        margin-bottom: 7px;
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 600;
    }

    .field-group input,
    .field-group select {
        width: 100%;
        min-width: 0;
        height: 42px;
        padding: 0 11px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-surface);
        color: var(--color-text);
        font-family: inherit;
        font-size: 13px;
    }

    .field-group input:focus,
    .field-group select:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px var(--color-shadow);
    }

    /* Employee assignments */

    .assignments {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 4px 0 17px;
    }

    .assignment-tag {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 7px 11px;
        border: 1px solid var(--color-border);
        border-radius: 20px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 600;
    }

    .assignment-tag button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        padding: 0;
        border: none;
        border-radius: 50%;
        background: transparent;
        color: var(--color-primary);
        font-size: 16px;
        cursor: pointer;
    }

    .assignment-tag button:hover {
        background: var(--color-border);
    }

    .assignment-tag form {
        display: inline-flex;
        margin: 0;
    }

    .shift-actions {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
    }

    .text-btn {
        padding: 9px 4px;
        border: none;
        background: transparent;
        color: var(--color-primary);
        font-family: inherit;
        font-size: 12px;
        font-weight: 650;
        cursor: pointer;
        text-decoration: none;
    }

    .text-btn:hover {
        color: var(--color-primary-dark);
        text-decoration: underline;
    }

    .text-btn.remove {
        color: #C47B75;
        font-weight: 550;
    }

    .text-btn.remove:hover {
        color: #E06A62;
    }

    /* Empty states */

    .empty-state {
        margin-bottom: 16px;
        padding: 35px 20px;
        border: 1px dashed var(--color-border);
        border-radius: 14px;
        background: var(--color-surface);
        color: var(--color-muted);
        font-size: 12px;
        text-align: center;
    }

    .empty-state strong {
        display: block;
        margin-bottom: 7px;
        color: var(--color-text);
        font-size: 14px;
        font-weight: 650;
    }

    /* Schedule action buttons */

    .bottom-actions {
        display: flex;
        gap: 12px;
        margin: 22px 0 30px;
    }

    .save-btn,
    .publish-btn {
        min-height: 47px;
        border-radius: 9px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 650;
        cursor: pointer;
        transition: .2s ease;
    }

    .save-btn {
        flex: 1;
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        color: var(--color-primary);
    }

    .save-btn:hover {
        border-color: var(--color-primary);
        background: var(--color-surface-alt);
    }

    .publish-btn {
        flex: 1.6;
        border: 1px solid var(--color-primary);
        background: var(--color-primary);
        color: var(--color-background);
    }

    .publish-btn:hover {
        background: var(--color-primary-dark);
    }

    /* Schedule history */

    .section-heading {
        margin: 34px 0 16px;
        color: var(--color-text);
        font-size: 19px;
        font-weight: 650;
    }

    .history-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 11px;
        padding: 19px 21px;
        border: 1px solid var(--color-border);
        border-radius: 13px;
        background: var(--color-surface);
        transition: border-color .2s ease;
    }

    .history-card:hover {
        border-color: var(--color-primary);
    }

    .history-info {
        min-width: 0;
    }

    .history-info h3 {
        margin: 0 0 5px;
        color: var(--color-text);
        font-size: 14px;
        font-weight: 650;
    }

    .history-info p {
        margin: 0;
        color: var(--color-muted);
        font-size: 11px;
    }

    .history-meta {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-shrink: 0;
    }

    .history-status {
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 650;
    }

    .history-status.draft {
        background: rgba(197, 138, 79, .16);
        color: #C58A4F;
    }

    .history-status.published {
        background: var(--color-surface-alt);
        color: var(--color-primary);
    }

    .view-schedule-btn {
        border: none;
        background: transparent;
        color: var(--color-primary);
        font-family: inherit;
        font-size: 11px;
        font-weight: 650;
        cursor: pointer;
        text-decoration: none;
    }

    .view-schedule-btn:hover {
        text-decoration: underline;
    }

    .schedule-history-selector {
        display: flex;
        align-items: center;
        gap: 14px;
        width: min(48%, 480px);
        max-width: 480px;
        margin-left: auto;
        flex: 0 1 480px;
        min-width: 300px;
        padding: 13px 15px;
        border: 1px solid var(--color-border);
        border-radius: 12px;
        background: var(--color-surface);
    }
    .schedule-history-selector label { color: var(--color-muted); font-size: 12px; font-weight: 650; white-space: nowrap; }
    .schedule-history-selector select {
        flex: 1; min-width: 0; height: 40px; padding: 0 12px;
        border: 1px solid var(--color-border); border-radius: 9px;
        background: var(--color-background); color: var(--color-text);
        font: 600 12px 'Inter', Arial, sans-serif;
    }
    .schedule-history-selector option { background: var(--color-surface); color: var(--color-text); }

    @media (min-width:1100px) {
        .schedule-page {
            height: 100vh;
            height: 100dvh;
            min-height: 0;
            max-width: 1800px;
            margin: 0 auto;
            padding: 28px clamp(28px,3vw,54px) 24px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .schedule-heading { align-items: flex-start; flex: 0 0 auto; margin-bottom: 18px; }
        .schedule-actions { flex: 0 0 auto; margin-bottom: 18px; }
        .calendar-card { padding: 22px; margin-bottom: 0; height: 100%; overflow-y: auto; }
        .calendar-grid { gap: 8px; }
        .calendar-day { min-height: 70px; }
        .schedule-workspace {
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            grid-template-columns: minmax(390px,.92fr) minmax(0,1.08fr);
            gap: 24px;
        }
        .schedule-workspace .calendar-card { position: static; }
        .schedule-editor-panel { height: 100%; max-height: 100%; overflow-y: auto; overscroll-behavior: contain; padding: 0 8px 12px 0; }
        .shift-card { padding: 20px; margin-bottom: 14px; }
        .section-heading { margin-top: 28px; }
    }
    .schedule-workspace { display:grid; grid-template-columns:minmax(0,.95fr) minmax(0,1.05fr); align-items:stretch; gap:22px; min-height:0; }
    .schedule-editor-panel { min-width:0; max-height:none; overflow:visible; padding:0; }
    .schedule-editor-panel .selected-day-heading { margin-top:0; }
    .schedule-editor-panel .shift-card { margin-bottom:14px; }
    .calendar-card { min-width:0; }
    .schedule-actions { align-items:center; }

    /* Keep the desktop page fixed to the viewport; long shift lists scroll inside the editor. */
    @media (min-width: 1100px) {
        .schedule-page { height: 100vh; height: 100dvh; min-height: 0; overflow: hidden; display: flex; flex-direction: column; }
        .schedule-workspace { flex: 1 1 auto; min-height: 0; overflow: hidden; }
        .schedule-workspace .calendar-card { height: 100%; margin-bottom: 0; overflow-y: auto; }
        .schedule-editor-panel { height: 100%; max-height: 100%; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 0 8px 12px 0; }
    }

    /* Tablet */

    @media (max-width: 900px) {
        .schedule-workspace { grid-template-columns: minmax(0, 1fr); }
        .schedule-workspace .calendar-card { position: static; }
        .schedule-editor-panel { max-height: none; overflow: visible; padding-right: 0; }
        .schedule-heading { align-items: stretch; flex-direction: column; }
        .schedule-actions { flex-wrap: wrap; }
        .schedule-history-selector { margin: 0; width: 100%; max-width: none; min-width: 0; flex-basis: 100%; }
        .schedule-page {
            padding: 25px 22px 35px;
        }

        .calendar-day {
            min-height: 54px;
        }

        .time-fields {
            gap: 12px;
        }
    }

    /* Mobile */

    @media (max-width: 600px) {
        .schedule-page {
            padding: 22px 16px 30px;
        }

        .schedule-heading {
            margin-bottom: 20px;
        }

        .page-subtitle {
            font-size: 12px;
        }

        .schedule-actions {
            align-items: flex-start;
            flex-direction: column;
            flex-wrap: nowrap;
            margin-bottom: 19px;
            width: 100%;
        }

        .schedule-history-selector { width: 100%; max-width: none; flex-basis: auto; }

        .calendar-card {
            padding: 14px 11px;
            border-radius: 14px;
        }

        .calendar-header {
            margin-bottom: 17px;
        }

        .calendar-header h2 {
            font-size: 16px;
        }

        .month-btn {
            width: 34px;
            height: 34px;
        }

        .calendar-grid {
            gap: 4px;
        }

        .weekday {
            font-size: 10px;
            padding-bottom: 7px;
        }

        .calendar-day {
            min-height: 44px;
            gap: 3px;
            border-radius: 7px;
            font-size: 11px;
        }

        .calendar-day small {
            font-size: 7px;
        }

        .calendar-note {
            font-size: 10px;
        }

        .selected-day-heading h2 {
            font-size: 17px;
        }

        .selected-day-heading p {
            font-size: 11px;
        }

        .shift-card {
            padding: 17px;
        }

        .shift-card-header {
            margin-bottom: 16px;
        }

        .shift-card-header h3 {
            font-size: 13px;
        }

        .time-fields {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 13px;
        }

        .field-group label {
            font-size: 10px;
        }

        .field-group input,
        .field-group select {
            height: 40px;
            font-size: 12px;
        }

        .shift-actions {
            align-items: stretch;
        }

        .shift-actions > .field-group {
            flex-basis: 100%;
        }

        .shift-actions > button {
            align-self: flex-start;
        }

        .bottom-actions {
            gap: 8px;
        }

        .save-btn,
        .publish-btn {
            min-height: 44px;
            font-size: 11px;
        }

        .history-card {
            align-items: flex-start;
            flex-direction: column;
            padding: 16px;
        }

        .history-meta {
            width: 100%;
            justify-content: space-between;
        }

        .section-heading {
            font-size: 17px;
        }
    }

    @media (max-width: 360px) {
        .schedule-page {
            padding-left: 12px;
            padding-right: 12px;
        }

        .calendar-card {
            padding-left: 8px;
            padding-right: 8px;
        }

        .calendar-day {
            min-height: 39px;
            font-size: 10px;
        }

        .calendar-day small {
            font-size: 6px;
        }

        .time-fields {
            grid-template-columns: minmax(0, 1fr);
        }

        .bottom-actions {
            flex-direction: column;
        }

        .save-btn,
        .publish-btn {
            width: 100%;
            flex: 1;
        }
    }

    @media (min-width: 1500px) {
        .calendar-day {
            min-height: 78px;
        }

        .calendar-grid {
            gap: 10px;
        }
    }
</style>

<main class="schedule-page">

    <header class="schedule-heading">
        <div>
            <div class="eyebrow">TEAM SCHEDULING</div>

            <h1 class="page-title">Schedule management</h1>

            <p class="page-subtitle">
                Plan your team’s month, one shift at a time.
            </p>
        </div>

    </header>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert-validation">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="schedule-actions">

        <form action="{{ route('admin.schedules.store') }}" method="POST">
            @csrf

            <input
                type="hidden"
                name="schedule_month"
                value="{{ $month }}"
            >

            <button class="new-schedule-btn" type="submit">
                + New monthly schedule
            </button>
        </form>

        @if($selectedSchedule)
            <span class="draft-status">
                {{ $selectedSchedule->status }} · {{ $monthDate->format('M Y') }}
            </span>
        @endif

        @if($schedules->isNotEmpty())
            <div class="schedule-history-selector">
                <label for="scheduleHistorySelect">Monthly Schedule History</label>
                <select id="scheduleHistorySelect" onchange="if(this.value){window.location.href=this.value;}">
                    <option value="">Select a month...</option>
                    @foreach($schedules as $schedule)
                        @php $historyMonth = \Carbon\Carbon::parse($schedule->schedule_month); @endphp
                        <option value="{{ url('/admin/schedule-management') }}?month={{ $historyMonth->format('Y-m') }}"
                            {{ $historyMonth->format('Y-m') === $month ? 'selected' : '' }}>
                            {{ $historyMonth->format('F Y') }} · {{ $schedule->status }} · {{ $schedule->shifts_count }} {{ $schedule->shifts_count === 1 ? 'shift' : 'shifts' }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

    </div>

    <!-- Monthly Calendar and Selected Day Workspace -->

    <div class="schedule-workspace">

    <div class="calendar-card">

        <div class="calendar-header">

            <a
                class="month-btn"
                href="{{ url('/admin/schedule-management') }}?month={{ $monthDate->copy()->subMonth()->format('Y-m') }}"
                aria-label="Previous month"
            >
                ‹
            </a>

            <h2>{{ $monthDate->format('F Y') }}</h2>

            <a
                class="month-btn"
                href="{{ url('/admin/schedule-management') }}?month={{ $monthDate->copy()->addMonth()->format('Y-m') }}"
                aria-label="Next month"
            >
                ›
            </a>

        </div>

        <div class="calendar-grid">

            <div class="weekday">S</div>
            <div class="weekday">M</div>
            <div class="weekday">T</div>
            <div class="weekday">W</div>
            <div class="weekday">T</div>
            <div class="weekday">F</div>
            <div class="weekday">S</div>

            @php
                $daysInMonth = $monthDate->daysInMonth;
                $firstDayOfWeek = $monthDate->copy()->startOfMonth()->dayOfWeek;

                $selectedDay = \Carbon\Carbon::parse($selectedDate)->day;
            @endphp

            @for($i = 0; $i < $firstDayOfWeek; $i++)
                <div class="calendar-day empty"></div>
            @endfor

            @for($day = 1; $day <= $daysInMonth; $day++)

                @php
                    $calendarDate = $monthDate->copy()->day($day)->format('Y-m-d');

                    $dailyShifts = $selectedSchedule
                        ? $selectedSchedule->shifts->where('shift_date', $calendarDate)
                        : collect();

                    $dailyEmployeeCount = $dailyShifts
                        ->flatMap(function ($shift) {
                            return $shift->assignments->pluck('employee_id');
                        })
                        ->unique()
                        ->count();

                    $isSelected = $calendarDate === $selectedDate;
                    $dailyShiftCount = $dailyShifts->count();
                @endphp

                <a
                    href="{{ url('/admin/schedule-management') }}?month={{ $month }}&date={{ $calendarDate }}"
                    class="calendar-day {{ $dailyShiftCount === 0 ? 'no-shifts' : '' }} {{ $isSelected ? 'selected' : '' }}"
                >
                    <span class="day-date">{{ $day }}</span>
                    @if($dailyShiftCount > 0)
                        <small class="day-summary">
                            {{ $dailyShiftCount }} {{ $dailyShiftCount === 1 ? 'shift' : 'shifts' }}<br>
                            {{ $dailyEmployeeCount }} {{ $dailyEmployeeCount === 1 ? 'person' : 'people' }}
                        </small>
                    @endif
                </a>

            @endfor

        </div>

        <p class="calendar-note">
            Each day shows the number of shifts and unique employees assigned. Select a day to manage it.
        </p>

    </div>

    <section class="schedule-editor-panel">

    <!-- Selected Day -->

    <div class="selected-day-heading">

        <div>
            <h2>
                {{ \Carbon\Carbon::parse($selectedDate)->format('l, F j') }}
            </h2>

            <p>
                {{ $shifts->flatMap(function ($shift) {
                    return $shift->assignments->pluck('employee_id');
                })->unique()->count() }}
                employees scheduled · {{ $shifts->count() }}
                {{ $shifts->count() === 1 ? 'shift' : 'shifts' }}
            </p>
        </div>

    </div>

    @if(!$selectedSchedule)

        <div class="empty-state">
            <strong>No schedule for this month</strong>
            Create a monthly schedule to start assigning shifts.
        </div>

    @elseif($selectedSchedule->status === 'Published')

        <div class="alert alert-success">
            This schedule has been published. Editing is currently disabled.
        </div>

        <form
            action="{{ route('admin.schedules.reopen', $selectedSchedule->schedule_id) }}"
            method="POST"
            style="margin-bottom: 20px;"
            onsubmit="return confirm('Reopen this published schedule as a draft?');"
        >
            @csrf
            @method('PATCH')

            <button class="new-schedule-btn" type="submit">
                Edit Schedule
            </button>
        </form>

    @endif

    @if($selectedSchedule && $selectedSchedule->status === 'Draft')

        <!-- Existing Shifts -->

        @forelse($shifts as $shift)

            <div class="shift-card">

                <div class="shift-card-header">

                    <h3>
                        Shift · {{ \Carbon\Carbon::parse($shift->start_time)->format('g:i A') }}
                        – {{ \Carbon\Carbon::parse($shift->end_time)->format('g:i A') }}
                    </h3>

                    <span class="employee-count">
                        {{ $shift->assignments->count() }}
                        {{ $shift->assignments->count() === 1 ? 'employee' : 'employees' }}
                    </span>

                </div>

                <!-- Update Shift -->

                <form
                    action="{{ route('admin.schedules.shifts.update', $shift->shift_id) }}"
                    method="POST"
                >
                    @csrf
                    @method('PUT')

                    <div class="time-fields">

                        <div class="field-group">
                            <label for="start-{{ $shift->shift_id }}">Shift start</label>

                            <input
                                type="time"
                                id="start-{{ $shift->shift_id }}"
                                name="start_time"
                                value="{{ \Carbon\Carbon::parse($shift->start_time)->format('H:i') }}"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label for="end-{{ $shift->shift_id }}">Shift end</label>

                            <input
                                type="time"
                                id="end-{{ $shift->shift_id }}"
                                name="end_time"
                                value="{{ \Carbon\Carbon::parse($shift->end_time)->format('H:i') }}"
                                required
                            >
                        </div>

                        <div class="field-group">
                            <label for="break-{{ $shift->shift_id }}">Break duration (minutes)</label>

                            <input
                                type="number"
                                id="break-{{ $shift->shift_id }}"
                                name="break_minutes"
                                min="0"
                                value="{{ $shift->break_minutes }}"
                                required
                            >
                        </div>

                    </div>

                    <div class="shift-actions">
                        <button class="text-btn" type="submit">
                            Save shift changes
                        </button>
                    </div>

                </form>

                <!-- Employee Assignments -->

                <div class="assignments">

                    @forelse($shift->assignments as $assignment)

                        @php
                            $assignedUser = $assignment->employee->user ?? null;
                        @endphp

                        <div class="assignment-tag">

                            {{ $assignedUser
                                ? $assignedUser->first_name . ' ' . $assignedUser->last_name
                                : 'Employee #' . $assignment->employee_id
                            }}

                            <form
                                action="{{ route('admin.schedules.assignments.destroy', $assignment->assignment_id) }}"
                                method="POST"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" aria-label="Remove employee">
                                    ×
                                </button>
                            </form>

                        </div>

                    @empty

                        <span class="employee-count">
                            No employees assigned yet.
                        </span>

                    @endforelse

                </div>

                <!-- Add Employee -->

                <form
                    action="{{ route('admin.schedules.assignments.store', $shift->shift_id) }}"
                    method="POST"
                    class="shift-actions"
                >
                    @csrf

                    <div class="field-group" style="flex: 1; min-width: 180px;">

                        <label for="employee-{{ $shift->shift_id }}">
                            Assign employee
                        </label>

                        <select
                            id="employee-{{ $shift->shift_id }}"
                            name="employee_id"
                            required
                        >
                            <option value="">Select employee</option>

                            @foreach($employees as $employee)

                                @php
                                    $employeeUser = $employee->user;
                                    $alreadyAssigned = $shift->assignments
                                        ->contains('employee_id', $employee->employee_id);
                                @endphp

                                @if($employeeUser && !$alreadyAssigned)
                                    <option value="{{ $employee->employee_id }}">
                                        {{ $employeeUser->first_name }}
                                        {{ $employeeUser->last_name }}
                                    </option>
                                @endif

                            @endforeach

                        </select>

                    </div>

                    <button class="text-btn" type="submit">
                        + Add employee
                    </button>

                </form>

                <!-- Remove Shift -->

                <div class="shift-actions">

                    <form
                        action="{{ route('admin.schedules.shifts.destroy', $shift->shift_id) }}"
                        method="POST"
                        onsubmit="return confirm('Are you sure you want to remove this shift?');"
                    >
                        @csrf
                        @method('DELETE')

                        <button class="text-btn remove" type="submit">
                            Remove shift
                        </button>
                    </form>

                </div>

            </div>

        @empty

            <div class="empty-state">
                <strong>No shifts for this day</strong>
                Add a shift below to begin scheduling employees.
            </div>

        @endforelse

        <!-- Add New Shift -->

        <div class="shift-card">

            <div class="shift-card-header">
                <h3>Add another shift</h3>
            </div>

            <form
                action="{{ route('admin.schedules.shifts.store', $selectedSchedule->schedule_id) }}"
                method="POST"
            >
                @csrf

                <input
                    type="hidden"
                    name="shift_date"
                    value="{{ $selectedDate }}"
                >

                <div class="time-fields">

                    <div class="field-group">
                        <label for="new-start">Shift start</label>
                        <input
                            type="time"
                            id="new-start"
                            name="start_time"
                            required
                        >
                    </div>

                    <div class="field-group">
                        <label for="new-end">Shift end</label>
                        <input
                            type="time"
                            id="new-end"
                            name="end_time"
                            required
                        >
                    </div>

                    <div class="field-group">
                        <label for="new-break">Break duration (minutes)</label>
                        <input
                            type="number"
                            id="new-break"
                            name="break_minutes"
                            min="0"
                            value="0"
                            required
                        >
                    </div>

                </div>

                <button class="text-btn" type="submit">
                    + Add another shift
                </button>

            </form>

        </div>

        <!-- Schedule Actions -->

        <div class="bottom-actions">

            <form
                action="{{ route('admin.schedules.draft', $selectedSchedule->schedule_id) }}"
                method="POST"
                style="flex: 1;"
            >
                @csrf
                @method('PATCH')

                <button class="save-btn" type="submit" style="width: 100%;">
                    Save draft
                </button>
            </form>

            <form
                action="{{ route('admin.schedules.publish', $selectedSchedule->schedule_id) }}"
                method="POST"
                style="flex: 1.6;"
                onsubmit="return confirm('Are you sure you want to publish this schedule?');"
            >
                @csrf
                @method('PATCH')

                <button class="publish-btn" type="submit" style="width: 100%;">
                    Publish schedule
                </button>
            </form>

        </div>

    @endif

    </section>
    </div>



</main>

@endsection
