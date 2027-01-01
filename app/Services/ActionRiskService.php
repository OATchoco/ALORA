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

    /** A button or form needs no reading. This says nothing about whether the action itself is safe. */
    public const FORM_CONFIDENCE = ['value' => 1.0, 'basis' => 'Started from a button, so no message had to be read'];

    /** Company policy: these always need approval, even with a low score. */
    private const ALWAYS_APPROVED_BY_HR = ['attendance', 'payroll'];

    /** Words that point to a different kind of action. */
    private const OTHER_ACTIONS = [
        'roster' => '/\b(payroll|salary|gaji|attendance|anomal\w*|kehadiran)\b/i',
        'attendance' => '/\b(payroll|salary|gaji|schedule|roster|jadual)\b/i',
        'payroll' => '/\b(attendance|anomal\w*|kehadiran|schedule|roster|jadual)\b/i',
    ];

    public function __construct(private readonly MamdaniFuzzyService $fuzzy) {}

    /**
     * Four checks of equal weight: the message was read in a fixed format, the details are complete, the names match
     * one record, and it asks for one thing only. Each scores 1 when met directly and 0.5 when ALORA had to work the
     * value out. A name that fits several records, or a message with two meanings, makes the whole confidence 0.
     *
     * @param  array<string, bool>  $details  what the action needs => whether the message says it exactly
     * @param  int  $matches  how many records fit the name
     * @return array{value: float, basis: string}
     */
    public function confidence(string $prompt, string $action, array $details, int $matches, bool $isReadByGemini, bool $hasConflict = false, bool $isExactName = true): array
    {
        $inferred = array_keys(array_filter($details, fn (bool $isExact) => ! $isExact));
        $isMixed = $hasConflict || preg_match(self::OTHER_ACTIONS[$action], $prompt) === 1;

        $value = $isMixed || $matches !== 1 ? 0 : ($isReadByGemini ? 1 : 0.5)
            + ($inferred ? 0.5 : 1)
            + ($isExactName ? 1 : 0.5)
            + 1;

        $notes = array_filter([
            $isReadByGemini ? 'Read by Gemini in a fixed format' : 'Read by the built-in rules',
            $inferred ? 'worked out by ALORA: '.implode(', ', $inferred) : 'all details given',
            $matches !== 1 ? "{$matches} records match the name" : ($isExactName ? null : 'only part of the name was given'),
            $isMixed ? 'the message can mean more than one thing' : null,
        ]);

        return ['value' => round($value / 4, 3), 'basis' => implode('; ', $notes)];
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
    public function attendanceImpact(int $flagged, int $teamSize, int $highestCount): array
    {
        $share = $teamSize > 0 ? $flagged / $teamSize * 50 : 0;

        return [
            'value' => round(min(100, $share + min(50, $highestCount * 6)), 1),
            'basis' => "{$flagged} of {$teamSize} staff flagged; highest is {$highestCount} incidents for one person",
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
            ? ['value' => 90, 'basis' => 'Nobody has approved this draft yet, so it can be discarded. Approved payroll is final']
            : ['value' => 60, 'basis' => 'The draft can be rejected, but an email that was sent cannot be recalled'];

        $result = $this->fuzzy->evaluate($confidence['value'], $impact['value'], $sensitivity, $reversibility['value']);

        return [
            ...(in_array($category, self::ALWAYS_APPROVED_BY_HR, true) ? $this->fuzzy->withMinimumTier($result, 2) : $result),
            'basis' => [
                'intent_confidence' => $confidence['basis'],
                'impact_magnitude' => $impact['basis'],
                'data_sensitivity' => $sensitivityBasis,
                'action_reversibility' => $reversibility['basis'],
            ],
        ];
    }
}
