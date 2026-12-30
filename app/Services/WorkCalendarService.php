<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PublicHoliday;
use App\Models\Shift;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class WorkCalendarService
{
    /**
     * Classify a date for one employee: normal, rest_day or public_holiday.
     * A rostered shift decides first; without one, Sunday is treated as the weekly rest day.
     */
    public function dayType(Employee $employee, Carbon $date): string
    {
        if ($this->isPublicHoliday($date)) {
            return 'public_holiday';
        }

        $shift = $this->shiftOn($employee, $date);
        $isRestDay = $shift ? $shift->is_rest_day : $date->isSunday();

        return $isRestDay ? 'rest_day' : 'normal';
    }

    /**
     * Dates in the range that actually use up leave.
     * Weekdays count unless rostered as a rest day; weekends count only when the employee is rostered to work.
     *
     * @return list<string>
     */
    public function workingDates(Employee $employee, Carbon $start, Carbon $end): array
    {
        $dates = [];

        foreach (CarbonPeriod::create($start, $end) as $day) {
            $date = Carbon::parse($day);

            if ($this->isPublicHoliday($date)) {
                continue;
            }

            $shift = $this->shiftOn($employee, $date);

            if ($shift ? ! $shift->is_rest_day : $date->isWeekday()) {
                $dates[] = $date->toDateString();
            }
        }

        return $dates;
    }

    public function shiftOn(Employee $employee, Carbon $date): ?Shift
    {
        return Shift::where('employee_id', $employee->id)
            ->whereDate('shift_date', $date->toDateString())
            ->where('status', '!=', 'cancelled')
            ->first();
    }

    private function isPublicHoliday(Carbon $date): bool
    {
        return PublicHoliday::where('is_active', true)
            ->whereNull('state_code')
            ->whereDate('holiday_date', $date->toDateString())
            ->exists();
    }
}
