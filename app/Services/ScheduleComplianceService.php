<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Employment Act 1955 limits that no roster change may break, whatever its risk score is.
 */
class ScheduleComplianceService
{
    private const WEEKLY_HOURS = 45;

    private const DAILY_HOURS = 12;

    private const WORK_DAYS_PER_WEEK = 6;

    private const SHIFT_WORKER_REST_HOURS = 30;

    private const HOURS_BEFORE_BREAK = 5;

    private const BREAK_MINUTES = 30;

    /**
     * Check the week of a date as it would be after the change.
     *
     * @param  list<int>  $without  shifts that the change removes
     * @param  Shift|null  $with  the shift that the change adds, which may not be saved yet
     * @return list<string> one sentence for each broken limit
     */
    public function violations(Employee $employee, Carbon $date, array $without = [], ?Shift $with = null): array
    {
        $monday = $date->copy()->startOfWeek(Carbon::MONDAY);
        $shifts = Shift::where('employee_id', $employee->id)
            ->whereDate('shift_date', '>=', $monday->copy()->subWeeks(2)->toDateString())
            ->whereDate('shift_date', '<=', $monday->copy()->addDays(20)->toDateString())
            ->whereKeyNot($without)
            ->get()
            ->when($with, fn (Collection $shifts) => $shifts->push($with))
            ->where('status', '!=', 'cancelled')
            ->where('is_rest_day', false);

        $week = $this->inWeek($shifts, $monday);
        $days = $week->groupBy(fn (Shift $shift) => $shift->shift_date->toDateString());
        $name = $employee->full_name;
        $broken = [];

        foreach ($days as $day => $dayShifts) {
            $label = Carbon::parse($day)->format('D, d M Y');

            if ($dayShifts->sum(fn (Shift $shift) => $shift->netHours()) > self::DAILY_HOURS) {
                $broken[] = "{$name} would work more than ".self::DAILY_HOURS." hours on {$label} (sections 60A(7) and 60C).";
            }

            if ($dayShifts->contains(fn (Shift $shift) => $shift->netHours() * 60 + $shift->break_minutes > self::HOURS_BEFORE_BREAK * 60 && $shift->break_minutes < self::BREAK_MINUTES)) {
                $broken[] = "{$name} needs a break of at least ".self::BREAK_MINUTES.' minutes in a shift longer than '.self::HOURS_BEFORE_BREAK." hours on {$label} (section 60A(1)).";
            }
        }

        if ($days->count() > self::WORK_DAYS_PER_WEEK || ($employee->is_shift_worker && ! $this->hasLongRest($shifts, $monday))) {
            $broken[] = "{$name} would have no ".($employee->is_shift_worker ? self::SHIFT_WORKER_REST_HOURS.'-hour rest' : 'rest day')." in the week of {$monday->format('d M Y')} (section 59).";
        }

        if ($hours = $this->excessHours($employee, $shifts, $monday)) {
            $broken[] = $hours;
        }

        return $broken;
    }

    /**
     * Shift workers may pass 45 hours in one week when every three-week average stays within it.
     *
     * @param  Collection<int, Shift>  $shifts
     */
    private function excessHours(Employee $employee, Collection $shifts, Carbon $monday): ?string
    {
        $hours = fn (int $weekOffset): float => $this->inWeek($shifts, $monday->copy()->addWeeks($weekOffset))->sum(fn (Shift $shift) => $shift->netHours());

        if (! $employee->is_shift_worker) {
            return $hours(0) > self::WEEKLY_HOURS
                ? "{$employee->full_name} would work {$hours(0)} hours in the week of {$monday->format('d M Y')}; the limit is ".self::WEEKLY_HOURS.' (section 60A(1)).'
                : null;
        }

        foreach ([-2, -1, 0] as $first) {
            $average = round(($hours($first) + $hours($first + 1) + $hours($first + 2)) / 3, 1);

            if ($average > self::WEEKLY_HOURS) {
                return "{$employee->full_name} would work {$average} hours a week on average over three weeks; the limit is ".self::WEEKLY_HOURS.' (section 60C).';
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, Shift>  $shifts
     */
    private function hasLongRest(Collection $shifts, Carbon $monday): bool
    {
        $nextMonday = $monday->copy()->addWeek();
        $restStart = null;

        foreach ($shifts->sortBy(fn (Shift $shift) => $this->startsAt($shift)->timestamp) as $shift) {
            $start = $this->startsAt($shift);

            if ($start->gt($monday) && ($restStart === null || ($restStart->lt($nextMonday) && $restStart->diffInHours($start) >= self::SHIFT_WORKER_REST_HOURS))) {
                return true;
            }

            $restStart = $start->copy()->addMinutes((int) round($shift->netHours() * 60) + $shift->break_minutes);
        }

        // Nothing is rostered after the last shift
        return $restStart === null || $restStart->lt($nextMonday);
    }

    private function startsAt(Shift $shift): Carbon
    {
        return Carbon::parse($shift->shift_date->toDateString().' '.$shift->start_time);
    }

    /**
     * @param  Collection<int, Shift>  $shifts
     * @return Collection<int, Shift>
     */
    private function inWeek(Collection $shifts, Carbon $monday): Collection
    {
        return $shifts->filter(fn (Shift $shift) => $shift->shift_date->betweenIncluded($monday, $monday->copy()->addDays(6)));
    }
}
