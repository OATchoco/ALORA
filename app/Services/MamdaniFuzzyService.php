<?php

namespace App\Services;

/**
 * Mamdani fuzzy inference for HR agent autonomy: MIN for AND, MAX aggregation and centroid defuzzification.
 */
class MamdaniFuzzyService
{
    /** The highest score that still belongs to Tier 1 and to Tier 2. */
    public const TIER_1_MAX = 30.0;

    public const TIER_2_MAX = 60.0;

    private const SETS = [
        'intent_confidence' => ['low' => [0.0, 0.0, 0.4, 0.6], 'medium' => [0.4, 0.65, 0.65, 0.85], 'high' => [0.75, 0.9, 1.0, 1.0]],
        'impact_magnitude' => self::PERCENT_SETS,
        'data_sensitivity' => self::PERCENT_SETS,
        'action_reversibility' => self::PERCENT_SETS,
    ];

    private const PERCENT_SETS = ['low' => [0.0, 0.0, 25.0, 45.0], 'medium' => [30.0, 50.0, 50.0, 70.0], 'high' => [55.0, 75.0, 100.0, 100.0]];

    private const OUTPUT_SETS = ['low' => [0.0, 0.0, 25.0, 40.0], 'medium' => [30.0, 50.0, 50.0, 70.0], 'high' => [60.0, 75.0, 100.0, 100.0]];

    private const LABELS = [
        'intent_confidence' => 'Confidence',
        'impact_magnitude' => 'Anomaly/Financial Size',
        'data_sensitivity' => 'Sensitivity',
        'action_reversibility' => 'Reversibility',
    ];

    /**
     * Confidence, size, sensitivity, reversibility, then the risk. An empty set means any value.
     * R1 to R11 are the representative rules of the design. R12 to R16 complete them for the remaining medium
     * cases, and every combination that is still not listed is High risk (rule R-ALL).
     */
    private const RULES = [
        'R1' => [['high'], ['low'], ['low'], ['high'], 'low'],
        'R2' => [['high'], ['low'], ['medium'], ['high'], 'medium'],
        'R3' => [['high'], ['medium'], ['low'], ['high'], 'medium'],
        'R4' => [['medium'], ['low'], ['low'], ['high'], 'medium'],
        'R5' => [['high'], ['medium'], ['medium'], ['medium'], 'medium'],
        'R6' => [['low'], [], [], [], 'high'],
        'R7' => [[], ['high'], [], [], 'high'],
        'R8' => [[], [], ['high'], ['low'], 'high'],
        'R9' => [['medium'], ['medium'], ['high'], [], 'high'],
        'R10' => [['medium'], [], ['medium'], ['low'], 'high'],
        'R11' => [['high'], ['low'], ['high'], ['high'], 'medium'],
        'R12' => [['high'], ['low'], ['low', 'medium'], ['medium'], 'medium'],
        'R13' => [['high'], ['medium'], ['low'], ['medium'], 'medium'],
        'R14' => [['high'], ['medium'], ['medium'], ['high'], 'medium'],
        'R15' => [['medium'], ['low'], ['medium'], ['medium', 'high'], 'medium'],
        'R16' => [['medium'], ['medium'], ['low'], ['medium', 'high'], 'medium'],
    ];

    private const TIERS = [
        1 => ['Tier 1: Autonomous Execution', 'Low risk & easily reversible. Agent executes automatically and logs audit trail.', 'emerald'],
        2 => ['Tier 2: Draft for Approval', 'Moderate risk. Agent prepares a draft for HR Admin approval.', 'amber'],
        3 => ['Tier 3: Human-Only Escalation (HITL)', 'High risk or unclear. Nothing runs until an HR Admin decides.', 'rose'],
    ];

    /**
     * @param  float  $intentConfidence  0.0 - 1.0 (higher = clearer intent)
     * @param  float  $impactMagnitude  0 - 100 (higher = bigger anomaly or financial size)
     * @param  float  $dataSensitivity  0 - 100 (higher = PII/payroll/confidential data)
     * @param  float  $actionReversibility  0 - 100 (higher = easier to undo/reverse)
     * @return array{
     *     inputs: array<string, float|null>,
     *     memberships: array<string, array<string, float>>,
     *     fired_rules: list<array<string, mixed>>,
     *     risk_score: float,
     *     autonomy_tier: int,
     *     tier_label: string,
     *     tier_description: string,
     *     color: string
     * }
     */
    public function evaluate(
        float $intentConfidence,
        float $impactMagnitude,
        float $dataSensitivity,
        float $actionReversibility
    ): array {
        $inputs = [
            'intent_confidence' => $intentConfidence,
            'impact_magnitude' => $impactMagnitude,
            'data_sensitivity' => $dataSensitivity,
            'action_reversibility' => $actionReversibility,
        ];

        foreach ($inputs as $name => $value) {
            if (! is_finite($value) || $value < 0 || $value > ($name === 'intent_confidence' ? 1 : 100)) {
                return $this->failClosed($inputs, self::LABELS[$name].' is missing or out of range');
            }
        }

        $memberships = [];
        foreach ($inputs as $name => $value) {
            $memberships[$name] = array_map(fn (array $set) => $this->trapezoid($value, ...$set), self::SETS[$name]);
        }

        $firedRules = $this->fire($memberships);

        if ($firedRules === []) {
            return $this->failClosed($inputs, 'No rule covers this case', $memberships);
        }

        $aggregated = ['low' => 0.0, 'medium' => 0.0, 'high' => 0.0];
        foreach ($firedRules as $rule) {
            $risk = strtolower($rule['consequent']);
            $aggregated[$risk] = max($aggregated[$risk], $rule['firing_strength']);
        }

        $numerator = 0.0;
        $denominator = 0.0;

        for ($x = 0; $x <= 100; $x++) {
            $height = max(array_map(fn (string $risk) => min($aggregated[$risk], $this->trapezoid($x, ...self::OUTPUT_SETS[$risk])), array_keys($aggregated)));
            $numerator += $x * $height;
            $denominator += $height;
        }

        if ($denominator <= 0.0) {
            return $this->failClosed($inputs, 'The score could not be calculated', $memberships);
        }

        $riskScore = round($numerator / $denominator, 2);

        return $this->result($inputs, $memberships, $firedRules, $riskScore, match (true) {
            $riskScore <= self::TIER_1_MAX => 1,
            $riskScore <= self::TIER_2_MAX => 2,
            default => 3,
        });
    }

    /**
     * Company policy can ask for a stricter tier than the score does, never for a looser one.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    public function withMinimumTier(array $result, int $tier): array
    {
        return $result['autonomy_tier'] >= $tier ? $result : [...$result, ...$this->tier($tier)];
    }

    /**
     * @param  array<string, array<string, float>>  $memberships
     * @return list<array{id: string, rule: string, consequent: string, firing_strength: float}>
     */
    private function fire(array $memberships): array
    {
        $names = array_keys(self::LABELS);
        $fired = [];

        foreach (self::RULES as $id => $rule) {
            $risk = $rule[4];
            $strengths = [];
            $conditions = [];

            foreach ($names as $index => $name) {
                if ($rule[$index] !== []) {
                    $strengths[] = max(array_map(fn (string $set) => $memberships[$name][$set], $rule[$index]));
                    $conditions[] = self::LABELS[$name].' is '.implode(' or ', array_map(ucfirst(...), $rule[$index]));
                }
            }

            $fired[] = $this->firedRule($id, 'IF '.implode(' AND ', $conditions).' THEN Risk is '.ucfirst($risk), $risk, min($strengths));
        }

        $fired[] = $this->firedRule('R-ALL', 'IF no other rule covers this combination THEN Risk is High', 'high', $this->uncoveredStrength($memberships));

        return array_values(array_filter($fired, fn (array $rule) => $rule['firing_strength'] > 0.0));
    }

    /**
     * How strongly the inputs belong to a combination that none of the listed rules describes.
     *
     * @param  array<string, array<string, float>>  $memberships
     */
    private function uncoveredStrength(array $memberships): float
    {
        $levels = ['low', 'medium', 'high'];
        $strongest = 0.0;

        foreach ($levels as $confidence) {
            foreach ($levels as $size) {
                foreach ($levels as $sensitivity) {
                    foreach ($levels as $reversibility) {
                        $combination = [$confidence, $size, $sensitivity, $reversibility];

                        if (! $this->isCovered($combination)) {
                            $strongest = max($strongest, min(
                                $memberships['intent_confidence'][$confidence],
                                $memberships['impact_magnitude'][$size],
                                $memberships['data_sensitivity'][$sensitivity],
                                $memberships['action_reversibility'][$reversibility],
                            ));
                        }
                    }
                }
            }
        }

        return $strongest;
    }

    /**
     * @param  list<string>  $combination
     */
    private function isCovered(array $combination): bool
    {
        foreach (self::RULES as $rule) {
            $matches = array_filter($combination, fn (string $level, int $index) => $rule[$index] === [] || in_array($level, $rule[$index], true), ARRAY_FILTER_USE_BOTH);

            if (count($matches) === count($combination)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{id: string, rule: string, consequent: string, firing_strength: float}
     */
    private function firedRule(string $id, string $rule, string $risk, float $strength): array
    {
        return ['id' => $id, 'rule' => $rule, 'consequent' => strtoupper($risk), 'firing_strength' => round($strength, 3)];
    }

    /**
     * Without a usable score a person has to decide.
     *
     * @param  array<string, float>  $inputs
     * @param  array<string, array<string, float>>|null  $memberships
     * @return array<string, mixed>
     */
    private function failClosed(array $inputs, string $reason, ?array $memberships = null): array
    {
        $memberships ??= array_fill_keys(array_keys($inputs), ['low' => 0.0, 'medium' => 0.0, 'high' => 0.0]);

        return $this->result($inputs, $memberships, [$this->firedRule('R-SAFE', "DEFAULT SAFETY RULE: {$reason} -> Risk is High", 'high', 1.0)], 100.0, 3);
    }

    /**
     * @param  array<string, float>  $inputs
     * @param  array<string, array<string, float>>  $memberships
     * @param  list<array<string, mixed>>  $firedRules
     * @return array<string, mixed>
     */
    private function result(array $inputs, array $memberships, array $firedRules, float $riskScore, int $tier): array
    {
        return [
            // JSON has no NaN or infinity
            'inputs' => array_map(fn (float $value) => is_finite($value) ? round($value, 2) : null, $inputs),
            'memberships' => array_map(fn (array $sets) => array_map(fn (float $degree) => round($degree, 3), $sets), $memberships),
            'fired_rules' => $firedRules,
            'risk_score' => $riskScore,
            ...$this->tier($tier),
        ];
    }

    /**
     * @return array{autonomy_tier: int, tier_label: string, tier_description: string, color: string}
     */
    private function tier(int $tier): array
    {
        [$label, $description, $color] = self::TIERS[$tier];

        return ['autonomy_tier' => $tier, 'tier_label' => $label, 'tier_description' => $description, 'color' => $color];
    }

    /**
     * A triangle is a trapezoid with an equal second and third point.
     */
    private function trapezoid(float $x, float $a, float $b, float $c, float $d): float
    {
        return match (true) {
            $x >= $b && $x <= $c => 1.0,
            $x <= $a || $x >= $d => 0.0,
            $x < $b => ($x - $a) / ($b - $a),
            default => ($d - $x) / ($d - $c),
        };
    }
}
