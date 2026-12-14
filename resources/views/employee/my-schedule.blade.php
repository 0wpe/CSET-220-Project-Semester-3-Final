
@extends('layouts.app')

@section('title', 'My Schedule | Tempo HR')

@section('content')

@include('partials.navbar', ['activePage' => 'schedule'])

<style>
    .schedule-page {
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

    .schedule-content-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(300px, 0.85fr);
        gap: clamp(20px, 2.2vw, 32px);
        align-items: start;
    }

    .schedule-main-column,
    .schedule-side-column {
        min-width: 0;
    }

    .calendar-card,
    .stat-card,
    .upcoming-card {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        box-shadow: 0 4px 16px var(--color-shadow);
    }

    /* Calendar */

    .calendar-card {
        padding: clamp(17px, 2vw, 26px);
        border-radius: 20px;
    }

    .calendar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 22px;
    }

    .calendar-month {
        color: var(--color-text);
        font-size: clamp(16px, 1.3vw, 20px);
        font-weight: 700;
        text-align: center;
    }

    .month-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 11px;
        color: var(--color-primary);
        font-size: 24px;
        line-height: 1;
        cursor: pointer;
        transition: background 0.2s, color 0.2s, transform 0.2s;
    }

    .month-button:hover {
        background: var(--color-primary);
        color: var(--color-background);
        transform: translateY(-1px);
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: clamp(5px, 0.7vw, 9px);
    }

    .weekday {
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 700;
        text-align: center;
        padding-bottom: 8px;
    }

    .calendar-day {
        min-width: 0;
        min-height: clamp(42px, 4.2vw, 62px);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        background: var(--color-background);
        color: var(--color-muted);
        font-family: inherit;
        border: 1px solid transparent;
        border-radius: 11px;
        cursor: pointer;
        transition: border-color 0.2s, background 0.2s, transform 0.2s;
    }

    .calendar-day:not(.empty):hover {
        border-color: var(--color-primary);
        transform: translateY(-2px);
    }

    .calendar-day .day-number {
        font-size: clamp(12px, 1vw, 15px);
        font-weight: 600;
        line-height: 1.2;
    }

    .calendar-day .day-status {
        font-size: 9px;
        font-weight: 600;
        line-height: 1.2;
    }

    .calendar-day.work {
        background: var(--color-surface-alt);
        color: var(--color-primary);
    }

    .calendar-day.work .day-number {
        color: var(--color-text);
    }

    .calendar-day.off {
        background: var(--color-background);
        color: var(--color-muted);
    }

    .calendar-day.leave {
        background: var(--color-surface);
        border: 1px solid var(--color-primary);
        color: var(--color-primary);
    }

    .calendar-day.selected {
        background: var(--color-primary);
        border-color: var(--color-primary);
        color: var(--color-background);
        box-shadow: 0 4px 10px rgba(23, 100, 84, 0.2);
    }

    .calendar-day.selected .day-number,
    .calendar-day.selected .day-status {
        color: var(--color-background);
    }

    .calendar-day.empty {
        background: transparent;
        border: none;
        cursor: default;
    }

    .calendar-legend {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin: 22px 2px 0;
        padding-top: 17px;
        border-top: 1px solid var(--color-border);
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 7px;
        color: var(--color-muted);
        font-size: 11px;
        font-weight: 500;
    }

    .legend-color {
        width: 10px;
        height: 10px;
        flex-shrink: 0;
        border-radius: 3px;
    }

    .legend-work {
        background: var(--color-primary);
        opacity: 0.55;
    }

    .legend-off {
        background: var(--color-surface-alt);
    }

    .legend-leave {
        background: var(--color-surface);
        border: 1px solid var(--color-primary);
    }

    /* Monthly statistics */

    .schedule-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 13px;
        margin-top: 20px;
    }

    .stat-card {
        min-width: 0;
        padding: clamp(14px, 1.5vw, 20px);
        border-radius: 16px;
    }

    .stat-label {
        color: var(--color-muted);
        font-size: clamp(10px, 0.85vw, 12px);
        font-weight: 500;
        line-height: 1.4;
    }

    .stat-number {
        color: var(--color-text);
        font-size: clamp(25px, 2.2vw, 34px);
        font-weight: 700;
        letter-spacing: -1px;
        margin-top: 5px;
    }

    /* Next shift */

    .next-shift {
        position: relative;
        overflow: hidden;
        padding: clamp(22px, 2.2vw, 30px);
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        border-radius: 20px;
        color: var(--color-background);
        box-shadow: 0 8px 22px rgba(23, 100, 84, 0.13);
    }

    .next-shift::after {
        content: '';
        position: absolute;
        width: 190px;
        height: 190px;
        right: -75px;
        top: -95px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 50%;
        box-shadow: 0 0 0 25px rgba(255, 255, 255, 0.035),
                    0 0 0 50px rgba(255, 255, 255, 0.025);
        pointer-events: none;
    }

    .next-shift-label {
        position: relative;
        z-index: 1;
        color: var(--color-background);
        opacity: 0.8;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 13px;
    }

    .next-shift-time {
        position: relative;
        z-index: 1;
        font-size: clamp(27px, 2.5vw, 37px);
        font-weight: 700;
        letter-spacing: -1px;
        margin-bottom: 7px;
    }

    .next-shift-details {
        position: relative;
        z-index: 1;
        color: var(--color-background);
        opacity: 0.85;
        font-size: 12px;
    }

    /* Upcoming shifts */

    .upcoming-section {
        margin-top: 27px;
    }

    .section-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 15px;
    }

    .section-title {
        color: var(--color-text);
        font-size: clamp(16px, 1.3vw, 20px);
        font-weight: 700;
        letter-spacing: -0.3px;
        margin: 0;
    }

    .section-month {
        padding: 6px 11px;
        background: var(--color-surface-alt);
        border-radius: 20px;
        color: var(--color-primary);
        font-size: 10px;
        font-weight: 700;
    }

    .upcoming-list {
        display: flex;
        flex-direction: column;
        gap: 11px;
    }

    .upcoming-card {
        display: flex;
        align-items: center;
        gap: 15px;
        min-height: 86px;
        padding: 14px 16px;
        border-radius: 16px;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .upcoming-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 7px 18px var(--color-shadow);
    }

    .shift-date {
        width: 61px;
        height: 57px;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: var(--color-surface-alt);
        border-radius: 12px;
        color: var(--color-primary);
    }

    .shift-date-label {
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    .shift-date-number {
        font-size: 23px;
        font-weight: 700;
        line-height: 1.2;
    }

    .shift-info {
        min-width: 0;
    }

    .shift-time {
        color: var(--color-text);
        font-size: 15px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .shift-details {
        color: var(--color-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    /* Approved leave */

    .approved-leave {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 15px;
        padding: 15px 17px;
        background: var(--color-surface-alt);
        border: 1px solid var(--color-border);
        border-radius: 13px;
        color: var(--color-primary);
        font-size: 12px;
        font-weight: 600;
    }

    .approved-leave::before {
        content: '✓';
        display: flex;
        align-items: center;
        justify-content: center;
        width: 23px;
        height: 23px;
        flex-shrink: 0;
        background: var(--color-primary);
        border-radius: 50%;
        color: var(--color-background);
        font-size: 12px;
    }

    /* Back button */

    @media (min-width: 768px) {
        .back-button {
            display: none !important;
        }
    }

    .back-button {
        display: inline-block;
        margin-bottom: 20px;
        padding: 9px 16px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        color: var(--color-primary);
        background: var(--color-surface);
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: 0.2s;
    }

    .back-button:hover {
        background: var(--color-surface-alt);
        color: var(--color-primary-dark);
    }

    /* Responsive layout */

    @media (max-width: 1099px) {
        .schedule-content-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .schedule-side-column {
            display: grid;
            grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
            gap: 20px;
            align-items: start;
        }

        .upcoming-section {
            margin-top: 0;
        }

        .next-shift {
            min-height: 100%;
        }
    }

    @media (max-width: 767px) {
        .schedule-page {
            padding: 23px 18px 35px;
        }

        .page-header {
            margin-bottom: 22px;
        }

        .schedule-content-grid {
            gap: 20px;
        }

        .calendar-card {
            padding: 15px;
            border-radius: 17px;
        }

        .calendar-header {
            margin-bottom: 17px;
        }

        .calendar-grid {
            gap: 5px;
        }

        .calendar-day {
            min-height: 43px;
            border-radius: 8px;
        }

        .calendar-day .day-status {
            font-size: 8px;
        }

        .weekday {
            font-size: 10px;
        }

        .calendar-legend {
            gap: 12px;
            margin-top: 17px;
            padding-top: 14px;
        }

        .legend-item {
            font-size: 10px;
        }

        .schedule-stats {
            gap: 9px;
            margin-top: 14px;
        }

        .stat-card {
            padding: 13px 10px;
            border-radius: 13px;
        }

        .schedule-side-column {
            grid-template-columns: minmax(0, 1fr);
            gap: 20px;
        }

        .next-shift {
            min-height: auto;
            padding: 22px;
        }

        .upcoming-section {
            margin-top: 0;
        }
    }

    @media (max-width: 400px) {
        .schedule-page {
            padding-left: 14px;
            padding-right: 14px;
        }

        .calendar-card {
            padding: 12px;
        }

        .calendar-grid {
            gap: 4px;
        }

        .calendar-day {
            min-height: 39px;
        }

        .calendar-day .day-number {
            font-size: 11px;
        }

        .calendar-day .day-status {
            font-size: 7px;
        }

        .schedule-stats {
            gap: 7px;
        }

        .stat-card {
            padding: 11px 8px;
        }

        .stat-label {
            font-size: 9px;
        }

        .stat-number {
            font-size: 24px;
        }

        .calendar-legend {
            gap: 9px;
        }

        .legend-item {
            font-size: 9px;
        }
    }

    @media (min-width: 1500px) {
        .schedule-content-grid {
            grid-template-columns: minmax(0, 1.2fr) minmax(340px, 0.8fr);
            gap: 36px;
        }

        .calendar-card {
            padding: 28px;
        }

        .calendar-day {
            min-height: 65px;
        }

        .next-shift {
            padding: 32px;
        }

        .upcoming-card {
            min-height: 94px;
            padding: 17px 19px;
        }
    }


    /* Selected calendar day */
    .selected-day-card {
        margin-top: 18px;
        padding: 19px 21px;
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        box-shadow: 0 4px 16px var(--color-shadow);
    }

    .selected-day-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 13px;
    }

    .selected-day-title {
        margin: 0;
        color: var(--color-text);
        font-size: 16px;
        font-weight: 700;
    }

    .selected-day-content {
        color: var(--color-muted);
        font-size: 12px;
        line-height: 1.6;
    }

    .selected-shift-row {
        padding: 11px 0;
        border-top: 1px solid var(--color-border);
    }

    .selected-shift-row:first-child {
        border-top: 0;
        padding-top: 0;
    }

    .selected-shift-time {
        color: var(--color-text);
        font-size: 14px;
        font-weight: 700;
    }

    .request-leave-link {
        display: inline-flex;
        align-items: center;
        margin-top: 14px;
        padding: 9px 13px;
        border-radius: 9px;
        background: var(--color-surface-alt);
        color: var(--color-primary);
        font-size: 11px;
        font-weight: 700;
        text-decoration: none;
    }

    .request-leave-link:hover {
        background: var(--color-primary);
        color: var(--color-background);
    }

    .empty-schedule-message {
        padding: 15px;
        background: var(--color-surface-alt);
        border-radius: 12px;
        color: var(--color-muted);
        font-size: 12px;
        line-height: 1.6;
    }


    /* Desktop: trim vertical spacing so the month fits without scrolling */
    @media (min-width: 1100px) {
        .schedule-page {
            padding-top: 20px;
            padding-bottom: 20px;
        }

        .calendar-card {
            padding: 18px 24px;
        }

        .selected-day-card {
            padding: 16px 21px;
        }

        .stat-card {
            min-height: 0;
            padding: 14px 18px;
        }
    }
</style>

<main class="schedule-page">

    <a href="{{ route('employee.time-entry') }}" class="back-button">
        ← Back to Time Entry
    </a>

    <header class="page-header">
        <div class="eyebrow">MY TIME · PUBLISHED</div>
        <h1 class="page-title">My schedule</h1>
        <p class="page-subtitle">
            {{ $employee->user->first_name ?? 'Employee' }} {{ $employee->user->last_name ?? '' }}
            · EMP-{{ str_pad($employee->employee_id, 3, '0', STR_PAD_LEFT) }}
        </p>
    </header>

    <div class="schedule-content-grid">
        <div class="schedule-main-column">
            <section class="calendar-card">
                <div class="calendar-header">
                    <button type="button" class="month-button" id="previous-month" aria-label="Previous month">‹</button>
                    <div class="calendar-month" id="calendar-month"></div>
                    <button type="button" class="month-button" id="next-month" aria-label="Next month">›</button>
                </div>

                <div class="calendar-grid" id="calendar-grid">
                    <div class="weekday">S</div><div class="weekday">M</div><div class="weekday">T</div>
                    <div class="weekday">W</div><div class="weekday">T</div><div class="weekday">F</div><div class="weekday">S</div>
                </div>

                <div class="calendar-legend">
                    <div class="legend-item"><span class="legend-color legend-work"></span>Scheduled</div>
                    <div class="legend-item"><span class="legend-color legend-off"></span>Day off</div>
                    <div class="legend-item"><span class="legend-color legend-leave"></span>Approved leave</div>
                </div>
            </section>

            <section class="selected-day-card" aria-live="polite">
                <div class="selected-day-heading">
                    <h2 class="selected-day-title" id="selected-day-title">Select a date</h2>
                </div>
                <div class="selected-day-content" id="selected-day-content">
                    Select a calendar date to view your assigned shift details.
                </div>
                <a href="#" class="request-leave-link" id="request-leave-link" style="display:none;">Request leave for this date</a>
            </section>
        </div>

        <div class="schedule-side-column">
            <section class="next-shift">
                @if($nextShift)
                    <div class="next-shift-label">NEXT SHIFT · {{ \Carbon\Carbon::parse($nextShift['date'])->format('D, M j') }}</div>
                    <div class="next-shift-time">{{ $nextShift['start_time'] }} – {{ $nextShift['end_time'] }}</div>
                    <div class="next-shift-details">{{ $nextShift['hours_label'] }} · Published schedule</div>
                @else
                    <div class="next-shift-label">NEXT SHIFT</div>
                    <div class="next-shift-time">No upcoming shifts</div>
                    <div class="next-shift-details">There are currently no published shifts assigned to you.</div>
                @endif
            </section>

            <section class="upcoming-section">
                <div class="section-heading">
                    <h2 class="section-title">Upcoming shifts</h2>
                    <span class="section-month">Next 3</span>
                </div>

                <div class="upcoming-list">
                    @forelse($upcomingShifts as $shift)
                        <article class="upcoming-card">
                            <div class="shift-date">
                                <span class="shift-date-label">{{ \Carbon\Carbon::parse($shift['date'])->format('D, M') }}</span>
                                <span class="shift-date-number">{{ \Carbon\Carbon::parse($shift['date'])->format('j') }}</span>
                            </div>
                            <div class="shift-info">
                                <div class="shift-time">{{ $shift['start_time'] }} – {{ $shift['end_time'] }}</div>
                                <div class="shift-details">{{ $shift['hours_label'] }} · Published schedule</div>
                            </div>
                        </article>
                    @empty
                        <div class="empty-schedule-message">You do not have any upcoming shifts in the published schedule.</div>
                    @endforelse
                </div>

                @php
                    $futureApprovedLeave = collect($approvedLeaveDates ?? [])->filter(fn ($date) => $date >= now()->toDateString())->take(3);
                @endphp
                @forelse($futureApprovedLeave as $leaveDate)
                    <div class="approved-leave">
                        Approved leave · {{ \Carbon\Carbon::parse($leaveDate)->format('D, M j, Y') }}
                    </div>
                @empty
                    <div class="empty-schedule-message" style="margin-top:15px;">No upcoming approved leave.</div>
                @endforelse
            </section>

            <section class="schedule-stats">
                <div class="stat-card">
                    <div class="stat-label">Scheduled shifts</div>
                    <div class="stat-number" id="stat-scheduled">{{ $monthlyStats['scheduled_shifts'] ?? 0 }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Days off</div>
                    <div class="stat-number" id="stat-days-off">{{ $monthlyStats['days_off'] ?? 0 }}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Approved leave</div>
                    <div class="stat-number" id="stat-approved-leave">{{ $monthlyStats['approved_leave'] ?? 0 }}</div>
                </div>
            </section>
        </div>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const calendarGrid = document.getElementById('calendar-grid');
        const calendarMonth = document.getElementById('calendar-month');
        const previousMonthButton = document.getElementById('previous-month');
        const nextMonthButton = document.getElementById('next-month');
        const selectedDayTitle = document.getElementById('selected-day-title');
        const selectedDayContent = document.getElementById('selected-day-content');
        const requestLeaveLink = document.getElementById('request-leave-link');

        if (!calendarGrid || !calendarMonth || !previousMonthButton || !nextMonthButton) return;

        const scheduleData = @json($scheduleData ?? []);
        const approvedLeaveDates = new Set(@json($approvedLeaveDates ?? []));
        const leaveRequestUrl = @json(route('employee.leave-requests.index'));
        const todayString = @json(now()->toDateString());

        let currentMonth = Number(@json($currentMonth ?? now()->month - 1));
        let currentYear = Number(@json($currentYear ?? now()->year));
        let selectedDate = todayString;

        const weekdays = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
        const pad = value => String(value).padStart(2, '0');
        const dateKey = (year, month, day) => `${year}-${pad(month + 1)}-${pad(day)}`;

        function getMonthStats(year, month) {
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            let scheduledShifts = 0;
            const scheduledDates = new Set();
            let approvedLeaveCount = 0;

            for (let day = 1; day <= daysInMonth; day++) {
                const key = dateKey(year, month, day);
                const entry = scheduleData[key];
                if (entry && Array.isArray(entry.shifts) && entry.shifts.length) {
                    scheduledShifts += entry.shifts.length;
                    scheduledDates.add(key);
                }
                if (approvedLeaveDates.has(key)) approvedLeaveCount++;
            }

            const coveredDates = new Set([...scheduledDates, ...Array.from(approvedLeaveDates).filter(date => date.startsWith(`${year}-${pad(month + 1)}-`))]);
            return {
                scheduledShifts,
                daysOff: Math.max(0, daysInMonth - coveredDates.size),
                approvedLeave: approvedLeaveCount
            };
        }

        function updateStats() {
            const stats = getMonthStats(currentYear, currentMonth);
            document.getElementById('stat-scheduled').textContent = stats.scheduledShifts;
            document.getElementById('stat-days-off').textContent = stats.daysOff;
            document.getElementById('stat-approved-leave').textContent = stats.approvedLeave;
        }

        function renderSelectedDay(date) {
            selectedDate = date;
            const [year, month, day] = date.split('-').map(Number);
            const readableDate = new Date(year, month - 1, day).toLocaleDateString('en-US', {
                weekday: 'long', month: 'long', day: 'numeric', year: 'numeric'
            });
            const entry = scheduleData[date];
            const isLeave = approvedLeaveDates.has(date);
            const shifts = entry && Array.isArray(entry.shifts) ? entry.shifts : [];

            selectedDayTitle.textContent = readableDate;
            selectedDayContent.innerHTML = '';

            if (shifts.length) {
                shifts.forEach(shift => {
                    const row = document.createElement('div');
                    row.className = 'selected-shift-row';
                    const time = document.createElement('div');
                    time.className = 'selected-shift-time';
                    time.textContent = `${shift.start_time} – ${shift.end_time}`;
                    const details = document.createElement('div');
                    details.textContent = `${shift.hours_label} · ${Number(shift.break_minutes || 0)} minute break`;
                    row.append(time, details);
                    selectedDayContent.appendChild(row);
                });
            } else {
                selectedDayContent.textContent = isLeave
                    ? 'You have approved leave scheduled for this date.'
                    : 'No shift is assigned to you for this date. This is a day off.';
            }

            if (isLeave && shifts.length) {
                const leaveNote = document.createElement('div');
                leaveNote.className = 'selected-shift-row';
                leaveNote.textContent = 'You also have approved leave recorded for this date.';
                selectedDayContent.appendChild(leaveNote);
            }

            if (date >= todayString) {
                requestLeaveLink.href = `${leaveRequestUrl}?start_date=${encodeURIComponent(date)}`;
                requestLeaveLink.style.display = 'inline-flex';
            } else {
                requestLeaveLink.style.display = 'none';
            }

            renderCalendar();
        }

        function renderCalendar() {
            const monthName = new Date(currentYear, currentMonth).toLocaleString('en-US', { month: 'long' });
            calendarMonth.textContent = `${monthName} ${currentYear}`;
            calendarGrid.innerHTML = '';

            weekdays.forEach(day => {
                const heading = document.createElement('div');
                heading.className = 'weekday';
                heading.textContent = day;
                calendarGrid.appendChild(heading);
            });

            const firstDay = new Date(currentYear, currentMonth, 1).getDay();
            const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

            for (let i = 0; i < firstDay; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day empty';
                calendarGrid.appendChild(emptyDay);
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const key = dateKey(currentYear, currentMonth, day);
                const entry = scheduleData[key];
                const hasWork = !!(entry && Array.isArray(entry.shifts) && entry.shifts.length);
                const hasLeave = approvedLeaveDates.has(key);
                const status = hasLeave ? 'leave' : (hasWork ? 'work' : 'off');
                const statusLabel = status === 'work' ? 'Work' : status === 'leave' ? 'Leave' : 'Off';

                const dayButton = document.createElement('button');
                dayButton.type = 'button';
                dayButton.className = `calendar-day ${status}${key === selectedDate ? ' selected' : ''}`;
                dayButton.innerHTML = `<span class="day-number">${day}</span><span class="day-status">${statusLabel}</span>`;
                dayButton.setAttribute('aria-label', `${monthName} ${day}, ${statusLabel}`);
                dayButton.setAttribute('aria-pressed', key === selectedDate ? 'true' : 'false');
                dayButton.addEventListener('click', () => renderSelectedDay(key));
                calendarGrid.appendChild(dayButton);
            }
        }

        function changeMonth(amount) {
            currentMonth += amount;
            if (currentMonth < 0) { currentMonth = 11; currentYear--; }
            if (currentMonth > 11) { currentMonth = 0; currentYear++; }
            updateStats();
            renderCalendar();
            const firstOfMonth = dateKey(currentYear, currentMonth, 1);
            renderSelectedDay(firstOfMonth);
        }

        previousMonthButton.addEventListener('click', () => changeMonth(-1));
        nextMonthButton.addEventListener('click', () => changeMonth(1));

        updateStats();
        renderSelectedDay(selectedDate);
    });
</script>

@endsection
