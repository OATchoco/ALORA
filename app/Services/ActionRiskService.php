<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Works out the four fuzzy inputs from what was asked and what would change, and explains each one.
 * Gemini never supplies a score.
 */
class ActionRiskService
{
    /** How private the records are: 0 is a public roster, 100 is salary data. */
    private const SENSITIVITY = [
        'roster' => [15, 'Shift roster, visible to the whole team'],
        'annual_leave' => [20, 'Roster and annual leave balance'],
        'medical_leave' => [30, 'Roster and medical leave, which is personal'],
        'attendance' => [52, 'Personal attendance records'],
        'payroll' => [95, 'Confidential salary records'],
    ];

    /** Words that point to a different kind of action. */
    private const OTHER_ACTIONS = [
        'roster' => '/\b(payroll|salary|gaji|attendance|anomal\w*|kehadiran)\b/i',
        'attendance' => '/\b(payroll|salary|gaji|schedule|roster|jadual)\b/i',
        'payroll' => '/\b(attendance|anomal\w*|kehadiran|schedule|roster|jadual)\b/i',
    ];

    public function __construct(private readonly MamdaniFuzzyService $fuzzy) {}

    /**
     * Four checks of equal weight: the message was read in a fixed format, the details are complete,
     * the names match one record, and it asks for one thing only.
     *
     * @param  array<string, bool>  $details  what the action needs => whether the message says it
     * @param  int  $matches  how many records fit the name; 0 means that none was given
     * @return array{value: float, basis: string}
     */
    public function confidence(string $prompt, string $action, array $details, int $matches, bool $isReadByGemini, bool $hasConflict = false): array
    {
        $missing = array_keys(array_filter($details, fn (bool $isGiven) => ! $isGiven));
        $isMixed = $hasConflict || preg_match(self::OTHER_ACTIONS[$action], $prompt) === 1;

        $value = ($isReadByGemini ? 1 : 0.7)
            + (count($details) - count($missing)) / count($details)
            + ($matches > 0 ? 1 / $matches : 0)
            + ($isMixed ? 0 : 1);

        $notes = array_filter([
            $isReadByGemini ? 'Read by Gemini in a fixed format' : 'Read by the built-in rules',
            $missing ? 'not stated: '.implode(', ', $missing) : 'all details given',
            $matches > 1 ? "{$matches} records match the name" : null,
            $isMixed ? 'the message can mean more than one thing' : null,
        ]);

        return ['value' => round($value / 4, 2), 'basis' => implode('; ', $notes)];
    }

    /**
     * Replacing a published shift disturbs people more than filling an empty day. A team that is short of staff counts as well.
     *
     * @return array{value: float, basis: string}
     */
    public function rosterImpact(int $added, int $changed, int $away = 0, int $teamSize = 0): array
    {
        $changes = $added * 0.6 + $changed * 2;
        $absence = $teamSize > 0 ? $away / $teamSize * 100 : 0;
        $basis = "{$added} shift(s) added, {$changed} existing shift(s) changed or removed";

        return [
            'value' => round(min(100, max($changes, $absence)), 1),
            'basis' => $basis.($teamSize > 0 ? "; {$away} of {$teamSize} in the team away that day" : ''),
        ];
    }

    /**
     * @return array{value: float, basis: string}
     */
    public function attendanceImpact(int $flagged, int $teamSize, int $highestLateCount): array
    {
        $share = $teamSize > 0 ? $flagged / $teamSize * 50 : 0;

        return [
            'value' => round(min(100, $share + min(50, $highestLateCount * 6)), 1),
            'basis' => "{$flagged} of {$teamSize} staff flagged; highest is {$highestLateCount} late arrivals",
        ];
    }

    /**
     * A change of 20% from the normal wages already counts as the largest impact.
     *
     * @return array{value: float, basis: string}
     */
    public function payrollImpact(float $normalWages, float $adjustments): array
    {
        $percent = $normalWages > 0 ? $adjustments / $normalWages * 100 : 100;

        return [
            'value' => round(min(100, $percent * 5), 1),
            'basis' => 'Overtime, encashment and deductions change the normal wages by '.number_format($percent, 1).'%',
        ];
    }

    /**
     * @return array{value: float, basis: string}
     */
    public function rosterReversibility(Carbon $firstDate): array
    {
        return match (true) {
            $firstDate->isBefore(today()) => ['value' => 45, 'basis' => 'The date has passed, so the work cannot be undone'],
            $firstDate->isToday() => ['value' => 75, 'basis' => 'Can be rolled back until somebody clocks in today'],
            default => ['value' => 95, 'basis' => 'Can be rolled back with one click'],
        };
    }

    /**
     * @param  array{value: float, basis: string}  $confidence
     * @param  array{value: float, basis: string}  $impact
     * @param  array{value: float, basis: string}|null  $reversibility
     * @return array<string, mixed>
     */
    public function assess(array $confidence, array $impact, string $category, ?array $reversibility = null): array
    {
        [$sensitivity, $sensitivityBasis] = self::SENSITIVITY[$category];
        $reversibility ??= $category === 'payroll'
            ? ['value' => 15, 'basis' => 'Approved payroll is final']
            : ['value' => 60, 'basis' => 'The draft can be rejected, but an email that was sent cannot be recalled'];

        return [
            ...$this->fuzzy->evaluate($confidence['value'], $impact['value'], $sensitivity, $reversibility['value']),
            'basis' => [
                'intent_confidence' => $confidence['basis'],
                'impact_magnitude' => $impact['basis'],
                'data_sensitivity' => $sensitivityBasis,
                'action_reversibility' => $reversibility['basis'],
            ],
        ];
    }
}
