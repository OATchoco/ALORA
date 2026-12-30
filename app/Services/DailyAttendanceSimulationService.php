<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DailyAttendanceSimulationService
{
    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    private const GRACE_MINUTES = 10;

    private const THROTTLE_SECONDS = 60;

    /**
     * Lightweight real-time sync throttled to once per minute for serverless/web requests.
     *
     * @return array{clocked_in: int, clocked_out: int, skipped: bool}
     */
    public function syncIfDue(?Carbon $now = null): array
    {
        $flagPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'alora-att-sync.ts';

        if ($now === null && file_exists($flagPath)) {
            $lastRun = (int) @file_get_contents($flagPath);
            if ($lastRun > 0 && (time() - $lastRun) < self::THROTTLE_SECONDS) {
                return ['clocked_in' => 0, 'clocked_out' => 0, 'skipped' => true];
            }
        }

        $result = $this->syncUpToNow($now);

        if ($now === null) {
            @file_put_contents($flagPath, (string) time());
        }

        return $result + ['skipped' => false];
    }

    /**
     * Automatically generate realistic real-time clock-in and clock-out entries
     * around each scheduled shift's start_time and end_time up to $now (MYT).
     *
     * Rules:
     * - Evaluates active (non-cancelled) shifts from the last 14 days through today.
     * - Respects manual/leave/absent records and never mutates completed records.
     * - Real-time progressive: employees only clock in once $now passes their planned arrival
     *   time, and only clock out once $now passes their planned departure time.
     * - Realistic daily variation per department: ~58% of days have 0 late staff (everyone early/on-time);
     *   ~42% of days have at most 1 late staff per department (11–29 min late). Never 2+ late in one dept.
     *
     * @return array{clocked_in: int, clocked_out: int}
     */
    public function syncUpToNow(?Carbon $now = null, int $lookbackDays = 14): array
    {
        $now = ($now ? $now->copy() : Carbon::now(self::TIMEZONE))->setTimezone(self::TIMEZONE);
        $todayStr = $now->toDateString();
        $startStr = $now->copy()->subDays(max(0, $lookbackDays))->toDateString();

        $shifts = Shift::with(['employee', 'department'])
            ->whereDate('shift_date', '>=', $startStr)
            ->whereDate('shift_date', '<=', $todayStr)
            ->where('status', '!=', 'cancelled')
            ->where('is_rest_day', false)
            ->orderBy('shift_date')
            ->orderBy('department_id')
            ->orderBy('employee_id')
            ->get();

        if ($shifts->isEmpty()) {
            return ['clocked_in' => 0, 'clocked_out' => 0];
        }

        // Load existing logs in the same window keyed by "YYYY-MM-DD|employee_id"
        $existingLogs = AttendanceLog::whereDate('attendance_date', '>=', $startStr)
            ->whereDate('attendance_date', '<=', $todayStr)
            ->get()
            ->keyBy(fn (AttendanceLog $log) => $log->attendance_date->toDateString().'|'.$log->employee_id);

        $clockedInCount = 0;
        $clockedOutCount = 0;

        // Group shifts by date + department to enforce realistic per-department lateness cap (max 1 late/dept/day)
        $grouped = $shifts->groupBy(fn (Shift $s) => $s->shift_date->toDateString().'|'.$s->department_id);

        foreach ($grouped as $groupKey => $deptShifts) {
            [$dateStr, $deptIdStr] = explode('|', $groupKey);
            $deptId = (int) $deptIdStr;

            // Check if this department already has any late record logged on this date
            $alreadyHasLateInDept = $deptShifts->contains(function (Shift $s) use ($existingLogs, $dateStr): bool {
                $log = $existingLogs->get("{$dateStr}|{$s->employee_id}");

                return $log !== null && $log->status === 'late';
            });

            // Decide if this (date, department) has 0 late (~58%) or 1 late (~42%)
            $lateEmployeeId = null;
            if (! $alreadyHasLateInDept) {
                $eligible = $deptShifts->filter(function (Shift $s) use ($existingLogs, $dateStr): bool {
                    $log = $existingLogs->get("{$dateStr}|{$s->employee_id}");

                    return $log === null || ! in_array($log->status, ['on_leave', 'absent'], true);
                })->values();

                if ($eligible->isNotEmpty()) {
                    $deptMoodRoll = $this->hashInt("dept-mood|{$dateStr}|{$deptId}", 1, 100);
                    if ($deptMoodRoll > 58) {
                        $pickIdx = $this->hashInt("late-pick|{$dateStr}|{$deptId}", 0, $eligible->count() - 1);
                        $lateEmployeeId = $eligible[$pickIdx]->employee_id;
                    }
                }
            }

            foreach ($deptShifts as $shift) {
                $lookupKey = "{$dateStr}|{$shift->employee_id}";
                /** @var AttendanceLog|null $existing */
                $existing = $existingLogs->get($lookupKey);

                // Never overwrite leave, absent, or already completed clock-in/out logs
                if ($existing !== null) {
                    if (in_array($existing->status, ['on_leave', 'absent'], true)) {
                        continue;
                    }
                    if ($existing->actual_in !== null && $existing->actual_out !== null) {
                        continue;
                    }
                }

                $plan = $this->buildShiftClockPlan(
                    $shift,
                    $dateStr,
                    $shift->employee_id === $lateEmployeeId
                );

                // Not yet time for this employee to arrive today
                if ($now->lt($plan['planned_in'])) {
                    continue;
                }

                $shouldClockOut = $now->gte($plan['planned_out']);

                if ($existing === null) {
                    $created = AttendanceLog::create([
                        'employee_id' => $shift->employee_id,
                        'attendance_date' => $dateStr,
                        'scheduled_in' => $shift->start_time,
                        'actual_in' => $plan['planned_in']->format('H:i:s'),
                        'actual_out' => $shouldClockOut ? $plan['planned_out']->format('H:i:s') : null,
                        'late_minutes' => $plan['late_minutes'],
                        'status' => $plan['late_minutes'] > 0 ? 'late' : 'present',
                        'remarks' => $shouldClockOut
                            ? $plan['completed_remark']
                            : $plan['on_duty_remark'],
                    ]);

                    $existingLogs->put($lookupKey, $created);
                    $clockedInCount++;
                    if ($shouldClockOut) {
                        $clockedOutCount++;
                    }
                } elseif ($existing->actual_in !== null && $existing->actual_out === null && $shouldClockOut) {
                    // Progressive real-time clock-out once shift end time has passed
                    $existing->update([
                        'actual_out' => $plan['planned_out']->format('H:i:s'),
                        'remarks' => str_contains((string) $existing->remarks, 'Live shift simulation')
                            ? $plan['completed_remark']
                            : trim(($existing->remarks ? $existing->remarks.' · ' : '').'Auto clock-out'),
                    ]);
                    $clockedOutCount++;
                }
            }
        }

        return [
            'clocked_in' => $clockedInCount,
            'clocked_out' => $clockedOutCount,
        ];
    }

    /**
     * Build a live summary of today's shifts & real-time clock-in/out progress (MYT) for the Attendance UI.
     *
     * @return array<string, mixed>
     */
    public function getTodayLiveSummary(?Carbon $now = null): array
    {
        $now = ($now ? $now->copy() : Carbon::now(self::TIMEZONE))->setTimezone(self::TIMEZONE);
        $todayStr = $now->toDateString();

        $todayShifts = Shift::with(['employee', 'department'])
            ->whereDate('shift_date', $todayStr)
            ->where('status', '!=', 'cancelled')
            ->where('is_rest_day', false)
            ->orderBy('start_time')
            ->get();

        $todayLogs = AttendanceLog::whereDate('attendance_date', $todayStr)
            ->get()
            ->keyBy('employee_id');

        $onDuty = 0;
        $completed = 0;
        $upcoming = 0;
        $lateToday = 0;
        $onLeave = 0;
        $nextClockInAt = null;

        /** @var Collection<int, Shift> $todayShifts */
        foreach ($todayShifts as $shift) {
            $log = $todayLogs->get($shift->employee_id);

            if ($log && $log->status === 'on_leave') {
                $onLeave++;

                continue;
            }

            if ($log && $log->actual_in && $log->actual_out) {
                $completed++;
                if ($log->status === 'late') {
                    $lateToday++;
                }
            } elseif ($log && $log->actual_in) {
                $onDuty++;
                if ($log->status === 'late') {
                    $lateToday++;
                }
            } else {
                $upcoming++;
                $shiftStart = Carbon::parse($todayStr.' '.$shift->start_time, self::TIMEZONE);
                if ($nextClockInAt === null || $shiftStart->lt($nextClockInAt)) {
                    $nextClockInAt = $shiftStart;
                }
            }
        }

        return [
            'myt_now' => $now->format('D, d M Y · H:i').' MYT',
            'scheduled_today' => $todayShifts->count(),
            'on_duty' => $onDuty,
            'completed' => $completed,
            'upcoming' => $upcoming,
            'late_today' => $lateToday,
            'on_leave' => $onLeave,
            'next_shift_window' => $nextClockInAt ? $nextClockInAt->format('H:i') : null,
        ];
    }

    /**
     * Compute deterministic-random planned clock-in and clock-out timestamps around a shift's hours.
     *
     * @return array{planned_in: Carbon, planned_out: Carbon, late_minutes: int, on_duty_remark: string, completed_remark: string}
     */
    private function buildShiftClockPlan(Shift $shift, string $dateStr, bool $isLate): array
    {
        $scheduledStart = Carbon::parse($dateStr.' '.$shift->start_time, self::TIMEZONE);
        $scheduledEnd = Carbon::parse($dateStr.' '.$shift->end_time, self::TIMEZONE);
        if ($scheduledEnd->lte($scheduledStart)) {
            $scheduledEnd->addDay();
        }

        $empId = $shift->employee_id;

        if ($isLate) {
            // Reasonable late arrival: 11 to 29 minutes after scheduled start (past 10-min grace period)
            $inOffsetMin = $this->hashInt("late-min|{$dateStr}|{$empId}", self::GRACE_MINUTES + 1, 29);
            $lateMinutes = $inOffsetMin;
            $label = "Late by {$lateMinutes}m";
        } else {
            // ~68% arrive early (-18 to -2 min); ~32% arrive right on time (0 to +4 min, within grace period)
            $earlyRoll = $this->hashInt("arr-mode|{$dateStr}|{$empId}", 1, 100);
            if ($earlyRoll <= 68) {
                $inOffsetMin = -$this->hashInt("early-min|{$dateStr}|{$empId}", 2, 18);
                $label = 'Early arrival';
            } else {
                $inOffsetMin = $this->hashInt("ontime-min|{$dateStr}|{$empId}", 0, 4);
                $label = 'On-time arrival';
            }
            $lateMinutes = 0;
        }

        $inSec = $this->hashInt("in-sec|{$dateStr}|{$empId}", 0, 59);
        $plannedIn = $scheduledStart->copy()->addMinutes($inOffsetMin)->addSeconds($inSec);

        // Realistic departure: 0 to +17 minutes after scheduled end time
        $outOffsetMin = $this->hashInt("out-min|{$dateStr}|{$empId}", 0, 17);
        $outSec = $this->hashInt("out-sec|{$dateStr}|{$empId}", 0, 59);
        $plannedOut = $scheduledEnd->copy()->addMinutes($outOffsetMin)->addSeconds($outSec);

        return [
            'planned_in' => $plannedIn,
            'planned_out' => $plannedOut,
            'late_minutes' => $lateMinutes,
            'on_duty_remark' => "Auto clock-in ({$label} · Live shift simulation)",
            'completed_remark' => "Auto clock-in/out ({$label} · Live shift simulation)",
        ];
    }

    /**
     * Deterministic uniform integer in [$min, $max] derived from an unsigned crc32 hash.
     */
    private function hashInt(string $seed, int $min, int $max): int
    {
        if ($min >= $max) {
            return $min;
        }

        $hash = (int) sprintf('%u', crc32($seed));

        return $min + ($hash % ($max - $min + 1));
    }
}
