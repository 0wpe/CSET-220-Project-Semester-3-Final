<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Scheduling rules shared by the web and API admin controllers.
 *
 * Each check returns an error message when the action is not allowed,
 * or null when it may go ahead.
 */
class ScheduleService
{
    /**
     * A monthly schedule can only be created for the current or a future month.
     */
    public function monthCreationError(Carbon $monthStart): ?string
    {
        if ($monthStart->copy()->endOfMonth()->lt(Carbon::today())) {
            return 'Schedules cannot be created for past months.';
        }

        return null;
    }

    /**
     * Shifts can only be created or changed for today or a later date.
     */
    public function pastDateError(string|Carbon $date): ?string
    {
        if (Carbon::parse($date)->startOfDay()->lt(Carbon::today())) {
            return 'Past days cannot be scheduled or changed.';
        }

        return null;
    }

    /**
     * Shift times must describe a positive span that can hold the break.
     */
    public function shiftTimesError(string $startTime, string $endTime, int $breakMinutes): ?string
    {
        $start = Carbon::createFromFormat('H:i', substr($startTime, 0, 5));
        $end = Carbon::createFromFormat('H:i', substr($endTime, 0, 5));

        if ($end->lte($start)) {
            return 'The shift end time must be after the start time.';
        }

        if ($breakMinutes >= $start->diffInMinutes($end)) {
            return 'The break must be shorter than the shift.';
        }

        return null;
    }

    /**
     * Approved leave requests that overlap the given date range,
     * keyed by employee ID.
     *
     * @return Collection<int, Collection<int, LeaveRequest>>
     */
    public function approvedLeaveBetween(Carbon $from, Carbon $to): Collection
    {
        return $this->leaveBetween($from, $to, 'Approved');
    }

    /**
     * Pending leave requests that overlap the given date range,
     * keyed by employee ID.
     *
     * @return Collection<int, Collection<int, LeaveRequest>>
     */
    public function pendingLeaveBetween(Carbon $from, Carbon $to): Collection
    {
        return $this->leaveBetween($from, $to, 'Pending');
    }

    /**
     * Leave requests with a status that overlap a date range, keyed by employee ID.
     *
     * @return Collection<int, Collection<int, LeaveRequest>>
     */
    private function leaveBetween(Carbon $from, Carbon $to, string $status): Collection
    {
        return LeaveRequest::with('employee.user')
            ->where('status', $status)
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString())
            ->get()
            ->groupBy('employee_id');
    }

    /**
     * The approved leave request that covers an employee on a date, if any.
     */
    public function approvedLeaveOn(int $employeeId, string|Carbon $date): ?LeaveRequest
    {
        $day = Carbon::parse($date)->toDateString();

        return LeaveRequest::where('employee_id', $employeeId)
            ->where('status', 'Approved')
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->first();
    }

    /**
     * Another shift on the same day whose hours overlap this shift and
     * that the employee is already assigned to.
     */
    public function overlappingShiftFor(int $employeeId, Shift $shift): ?Shift
    {
        $start = $this->minutesOfDay($shift->start_time);
        $end = $this->minutesOfDay($shift->end_time);

        return Shift::whereDate('shift_date', Carbon::parse($shift->shift_date)->toDateString())
            ->where('shift_id', '!=', $shift->shift_id)
            ->whereHas('assignments', function ($query) use ($employeeId) {
                $query->where('employee_id', $employeeId);
            })
            ->get()
            ->first(function (Shift $other) use ($start, $end) {
                return $this->minutesOfDay($other->start_time) < $end
                    && $this->minutesOfDay($other->end_time) > $start;
            });
    }

    /**
     * Convert an "H:i" or "H:i:s" time to minutes after midnight.
     */
    private function minutesOfDay(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }

    /**
     * Check whether an employee can be assigned to a shift.
     */
    public function assignmentError(int $employeeId, Shift $shift): ?string
    {
        if ($error = $this->pastDateError($shift->shift_date)) {
            return $error;
        }

        $alreadyAssigned = ShiftAssignment::where('shift_id', $shift->shift_id)
            ->where('employee_id', $employeeId)
            ->exists();

        if ($alreadyAssigned) {
            return 'This employee is already assigned to this shift.';
        }

        $leave = $this->approvedLeaveOn($employeeId, $shift->shift_date);

        if ($leave) {
            return sprintf(
                'This employee is on approved %s from %s to %s and cannot be scheduled that day.',
                strtolower($leave->leave_type),
                $leave->start_date->format('M j'),
                $leave->end_date->format('M j')
            );
        }

        $overlap = $this->overlappingShiftFor($employeeId, $shift);

        if ($overlap) {
            return sprintf(
                'This employee is already working an overlapping shift (%s – %s) that day.',
                Carbon::parse($overlap->start_time)->format('g:i A'),
                Carbon::parse($overlap->end_time)->format('g:i A')
            );
        }

        return null;
    }

    /**
     * Check whether a shift can be moved to new times or a new date
     * without clashing with its assigned employees' leave or other shifts.
     */
    public function shiftChangeError(Shift $shift, string $date, string $startTime, string $endTime): ?string
    {
        if ($error = $this->pastDateError($shift->shift_date)) {
            return $error;
        }

        if ($error = $this->pastDateError($date)) {
            return $error;
        }

        $movedShift = $shift->replicate();
        $movedShift->shift_id = $shift->shift_id;
        $movedShift->shift_date = $date;
        $movedShift->start_time = $startTime;
        $movedShift->end_time = $endTime;

        foreach ($shift->assignments()->with('employee.user')->get() as $assignment) {
            $name = $this->employeeName($assignment);

            if ($this->approvedLeaveOn($assignment->employee_id, $date)) {
                return "{$name} is on approved leave on that date. Remove them from the shift first.";
            }

            if ($this->overlappingShiftFor($assignment->employee_id, $movedShift)) {
                return "{$name} would be double-booked by this change. Remove them from the other shift first.";
            }
        }

        return null;
    }

    /**
     * Shifts on past days, or with clock-in records, are kept as history.
     */
    public function shiftRemovalError(Shift $shift): ?string
    {
        if ($error = $this->pastDateError($shift->shift_date)) {
            return $error;
        }

        $hasAttendance = Attendance::whereIn(
            'assignment_id',
            $shift->assignments()->pluck('assignment_id')
        )->exists();

        if ($hasAttendance) {
            return 'Employees have already clocked in for this shift, so it cannot be removed.';
        }

        return null;
    }

    /**
     * An assignment on a past day, or with clock-in records, is kept as history.
     */
    public function assignmentRemovalError(ShiftAssignment $assignment): ?string
    {
        if ($error = $this->pastDateError($assignment->shift->shift_date)) {
            return $error;
        }

        if (Attendance::where('assignment_id', $assignment->assignment_id)->exists()) {
            return 'This employee has already clocked in for this shift, so they cannot be removed.';
        }

        return null;
    }

    /**
     * Delete a shift together with its employee assignments.
     */
    public function deleteShift(Shift $shift): void
    {
        $shift->assignments()->delete();
        $shift->delete();
    }

    /**
     * Copy a day's shifts and assignments onto other days of the same schedule.
     *
     * Days in the past are skipped, as are assignments that would place an
     * employee on leave or on overlapping shifts.
     *
     * @param  array<int, string>  $targetDates
     * @return array{days: int, shifts: int, assignments: int, skipped: array<int, string>}
     */
    public function copyDay(Schedule $schedule, string $sourceDate, array $targetDates): array
    {
        $sourceShifts = $schedule->shifts()
            ->with('assignments.employee.user')
            ->whereDate('shift_date', $sourceDate)
            ->orderBy('start_time')
            ->get();

        $result = ['days' => 0, 'shifts' => 0, 'assignments' => 0, 'skipped' => []];

        foreach ($targetDates as $targetDate) {
            if ($targetDate === $sourceDate || $this->pastDateError($targetDate)) {
                continue;
            }

            $result['days']++;

            foreach ($sourceShifts as $sourceShift) {
                // Reuse a matching shift if the day was already copied.
                $newShift = Shift::where('schedule_id', $schedule->schedule_id)
                    ->whereDate('shift_date', $targetDate)
                    ->get()
                    ->first(fn (Shift $existing) => $this->minutesOfDay($existing->start_time) === $this->minutesOfDay($sourceShift->start_time)
                        && $this->minutesOfDay($existing->end_time) === $this->minutesOfDay($sourceShift->end_time));

                if (!$newShift) {
                    $newShift = Shift::create([
                        'schedule_id' => $schedule->schedule_id,
                        'shift_date' => $targetDate,
                        'start_time' => $sourceShift->start_time,
                        'end_time' => $sourceShift->end_time,
                        'break_minutes' => $sourceShift->break_minutes,
                    ]);

                    $result['shifts']++;
                }

                foreach ($sourceShift->assignments as $assignment) {
                    $error = $this->assignmentError($assignment->employee_id, $newShift);

                    if ($error === 'This employee is already assigned to this shift.') {
                        continue;
                    }

                    if ($error) {
                        $result['skipped'][] = $this->employeeName($assignment)
                            . ' on ' . Carbon::parse($targetDate)->format('M j');

                        continue;
                    }

                    ShiftAssignment::create([
                        'shift_id' => $newShift->shift_id,
                        'employee_id' => $assignment->employee_id,
                    ]);

                    $result['assignments']++;
                }
            }
        }

        return $result;
    }

    /**
     * Resolve the target dates for a copy option within the schedule month.
     *
     * @return array<int, string>
     */
    public function copyTargets(Schedule $schedule, string $sourceDate, string $mode): array
    {
        $source = Carbon::parse($sourceDate);
        $monthEnd = Carbon::parse($schedule->schedule_month)->endOfMonth();
        $dates = [];

        if ($mode === 'next_day') {
            $next = $source->copy()->addDay();

            return $next->lte($monthEnd) ? [$next->toDateString()] : [];
        }

        for ($date = $source->copy()->addDay(); $date->lte($monthEnd); $date->addDay()) {
            $matches = match ($mode) {
                'same_weekday' => $date->dayOfWeek === $source->dayOfWeek,
                'weekdays' => $date->isWeekday(),
                'every_day' => true,
                default => false,
            };

            if ($matches) {
                $dates[] = $date->toDateString();
            }
        }

        return $dates;
    }

    private function employeeName(ShiftAssignment $assignment): string
    {
        $user = $assignment->employee?->user;

        return $user
            ? trim($user->first_name . ' ' . $user->last_name)
            : 'Employee #' . $assignment->employee_id;
    }
}
