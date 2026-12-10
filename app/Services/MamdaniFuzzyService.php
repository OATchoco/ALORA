<?php

namespace App\Services;

class MamdaniFuzzyService
{
    /**
     * Evaluate a deterministic Mamdani fuzzy inference system for HR agent autonomy.
     *
     * @param  float  $intentConfidence     0.0 - 1.0 (higher = clearer intent)
     * @param  float  $impactMagnitude      0 - 100 (higher = bigger operational/financial impact)
     * @param  float  $dataSensitivity      0 - 100 (higher = PII/payroll/confidential data)
     * @param  float  $actionReversibility  0 - 100 (higher = easier to undo/reverse)
     * @return array{
     *     inputs: array<string, float>,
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
        $ic = $this->clamp($intentConfidence, 0.0, 1.0);
        $im = $this->clamp($impactMagnitude, 0.0, 100.0);
        $ds = $this->clamp($dataSensitivity, 0.0, 100.0);
        $ar = $this->clamp($actionReversibility, 0.0, 100.0);

        // 1. Fuzzification
        $mu = [
            'intent_confidence' => [
                'low' => $this->trapezoid($ic, 0.0, 0.0, 0.35, 0.55),
                'medium' => $this->triangle($ic, 0.40, 0.65, 0.85),
                'high' => $this->trapezoid($ic, 0.75, 0.90, 1.0, 1.0),
            ],
            'impact_magnitude' => [
                'low' => $this->trapezoid($im, 0.0, 0.0, 25.0, 45.0),
                'medium' => $this->triangle($im, 30.0, 55.0, 75.0),
                'high' => $this->trapezoid($im, 65.0, 80.0, 100.0, 100.0),
            ],
            'data_sensitivity' => [
                'low' => $this->trapezoid($ds, 0.0, 0.0, 25.0, 45.0),
                'medium' => $this->triangle($ds, 30.0, 55.0, 75.0),
                'high' => $this->trapezoid($ds, 65.0, 80.0, 100.0, 100.0),
            ],
            'action_reversibility' => [
                'low' => $this->trapezoid($ar, 0.0, 0.0, 25.0, 45.0),
                'medium' => $this->triangle($ar, 30.0, 55.0, 75.0),
                'high' => $this->trapezoid($ar, 65.0, 80.0, 100.0, 100.0),
            ],
        ];

        // 2. Rule Evaluation (Mamdani MIN implication)
        $rules = [
            [
                'id' => 'R1',
                'rule' => 'IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW',
                'consequent' => 'low',
                'strength' => min(
                    $mu['intent_confidence']['high'],
                    $mu['impact_magnitude']['low'],
                    $mu['data_sensitivity']['low'],
                    $mu['action_reversibility']['high']
                ),
            ],
            [
                'id' => 'R2',
                'rule' => 'IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW',
                'consequent' => 'low',
                'strength' => min(
                    $mu['intent_confidence']['high'],
                    $mu['impact_magnitude']['low'],
                    $mu['data_sensitivity']['low']
                ),
            ],
            [
                'id' => 'R3',
                'rule' => 'IF Impact is MEDIUM AND Sensitivity is LOW THEN Risk is MEDIUM',
                'consequent' => 'medium',
                'strength' => min(
                    $mu['impact_magnitude']['medium'],
                    $mu['data_sensitivity']['low']
                ),
            ],
            [
                'id' => 'R4',
                'rule' => 'IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM',
                'consequent' => 'medium',
                'strength' => min(
                    $mu['data_sensitivity']['medium'],
                    $mu['action_reversibility']['medium']
                ),
            ],
            [
                'id' => 'R5',
                'rule' => 'IF Intent Confidence is MEDIUM AND Impact is LOW THEN Risk is MEDIUM',
                'consequent' => 'medium',
                'strength' => min(
                    $mu['intent_confidence']['medium'],
                    $mu['impact_magnitude']['low']
                ),
            ],
            [
                'id' => 'R6',
                'rule' => 'IF Sensitivity is MEDIUM AND Impact is LOW THEN Risk is MEDIUM',
                'consequent' => 'medium',
                'strength' => min(
                    $mu['data_sensitivity']['medium'],
                    $mu['impact_magnitude']['low']
                ),
            ],
            [
                'id' => 'R7',
                'rule' => 'IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM',
                'consequent' => 'medium',
                'strength' => min(
                    $mu['impact_magnitude']['medium'],
                    $mu['action_reversibility']['medium']
                ),
            ],
            [
                'id' => 'R8',
                'rule' => 'IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)',
                'consequent' => 'high',
                'strength' => $mu['data_sensitivity']['high'],
            ],
            [
                'id' => 'R9',
                'rule' => 'IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)',
                'consequent' => 'high',
                'strength' => $mu['impact_magnitude']['high'],
            ],
            [
                'id' => 'R10',
                'rule' => 'IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH',
                'consequent' => 'high',
                'strength' => $mu['action_reversibility']['low'],
            ],
            [
                'id' => 'R11',
                'rule' => 'IF Intent Confidence is LOW (Ambiguous Request) THEN Risk is HIGH',
                'consequent' => 'high',
                'strength' => $mu['intent_confidence']['low'],
            ],
            [
                'id' => 'R12',
                'rule' => 'IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM',
                'consequent' => 'medium',
                'strength' => min(
                    $mu['data_sensitivity']['medium'],
                    $mu['impact_magnitude']['medium']
                ),
            ],
        ];

        $firedRules = [];
        $aggregated = ['low' => 0.0, 'medium' => 0.0, 'high' => 0.0];

        foreach ($rules as $rule) {
            if ($rule['strength'] > 0.0) {
                $aggregated[$rule['consequent']] = max($aggregated[$rule['consequent']], $rule['strength']);
                $firedRules[] = [
                    'id' => $rule['id'],
                    'rule' => $rule['rule'],
                    'consequent' => strtoupper($rule['consequent']),
                    'firing_strength' => round($rule['strength'], 3),
                ];
            }
        }

        // Safety fallback if no rule fired
        if (empty($firedRules)) {
            $aggregated['medium'] = 0.5;
            $firedRules[] = [
                'id' => 'R-SAFE',
                'rule' => 'DEFAULT SAFETY RULE: Uncertain boundary conditions -> Risk is MEDIUM',
                'consequent' => 'MEDIUM',
                'firing_strength' => 0.5,
            ];
        }

        // 3. Centroid Defuzzification over universe [0, 100]
        $numerator = 0.0;
        $denominator = 0.0;

        for ($x = 0; $x <= 100; $x++) {
            $muLow = min($aggregated['low'], $this->trapezoid($x, 0.0, 0.0, 15.0, 32.0));
            $muMed = min($aggregated['medium'], $this->triangle($x, 28.0, 46.0, 64.0));
            $muHigh = min($aggregated['high'], $this->trapezoid($x, 58.0, 76.0, 100.0, 100.0));
            $muOut = max($muLow, $muMed, $muHigh);

            $numerator += $x * $muOut;
            $denominator += $muOut;
        }

        $riskScore = $denominator > 0.0 ? round($numerator / $denominator, 2) : 50.0;

        // 4. Map crisp risk score to 3 Autonomy Tiers
        if ($riskScore < 30.0) {
            $tier = 1;
            $tierLabel = 'Tier 1: Autonomous Execution';
            $tierDescription = 'Low risk & easily reversible. Agent executes automatically and logs audit trail.';
            $color = 'emerald';
        } elseif ($riskScore < 60.0) {
            $tier = 2;
            $tierLabel = 'Tier 2: Draft for Approval';
            $tierDescription = 'Moderate risk. Agent prepares a draft report/action for manager or HR confirmation.';
            $color = 'amber';
        } else {
            $tier = 3;
            $tierLabel = 'Tier 3: Human-Only Escalation (HITL)';
            $tierDescription = 'High risk, sensitive data, or low reversibility. Locked in HR Admin HITL approval queue.';
            $color = 'rose';
        }

        return [
            'inputs' => [
                'intent_confidence' => round($ic, 2),
                'impact_magnitude' => round($im, 1),
                'data_sensitivity' => round($ds, 1),
                'action_reversibility' => round($ar, 1),
            ],
            'memberships' => $this->roundMemberships($mu),
            'fired_rules' => $firedRules,
            'risk_score' => $riskScore,
            'autonomy_tier' => $tier,
            'tier_label' => $tierLabel,
            'tier_description' => $tierDescription,
            'color' => $color,
        ];
    }

    private function clamp(float $val, float $min, float $max): float
    {
        return max($min, min($max, $val));
    }

    private function triangle(float $x, float $a, float $b, float $c): float
    {
        if ($x <= $a || $x >= $c) {
            return 0.0;
        }
        if ($x === $b) {
            return 1.0;
        }
        if ($x < $b) {
            return ($x - $a) / ($b - $a);
        }

        return ($c - $x) / ($c - $b);
    }

    private function trapezoid(float $x, float $a, float $b, float $c, float $d): float
    {
        if ($x < $a || $x > $d) {
            return 0.0;
        }
        if ($x >= $b && $x <= $c) {
            return 1.0;
        }
        if ($x < $b) {
            return ($b === $a) ? 1.0 : ($x - $a) / ($b - $a);
        }

        return ($d === $c) ? 1.0 : ($d - $x) / ($d - $c);
    }

    /**
     * @param  array<string, array<string, float>>  $mu
     * @return array<string, array<string, float>>
     */
    private function roundMemberships(array $mu): array
    {
        $out = [];
        foreach ($mu as $var => $sets) {
            foreach ($sets as $set => $val) {
                $out[$var][$set] = round($val, 3);
            }
        }

        return $out;
    }
}
