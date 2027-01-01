<?php

namespace App\Http\Controllers;

use App\Services\MamdaniFuzzyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FuzzySimulatorController extends Controller
{
    public function index(MamdaniFuzzyService $fuzzy): View
    {
        $initial = $fuzzy->evaluate(0.88, 48, 52, 60);

        $presets = [
            [
                'name' => 'Tier 1: Shift Scheduling',
                'intent_confidence' => 0.94,
                'impact_magnitude' => 18,
                'data_sensitivity' => 15,
                'action_reversibility' => 92,
                'color' => 'emerald',
            ],
            [
                'name' => 'Tier 2: Attendance Anomaly Draft',
                'intent_confidence' => 0.88,
                'impact_magnitude' => 48,
                'data_sensitivity' => 52,
                'action_reversibility' => 60,
                'color' => 'amber',
            ],
            [
                'name' => 'Monthly Payroll Draft (before approval)',
                'intent_confidence' => 1.0,
                'impact_magnitude' => 10,
                'data_sensitivity' => 95,
                'action_reversibility' => 90,
                'color' => 'amber',
            ],
            [
                'name' => 'Tier 3: Exported Payroll',
                'intent_confidence' => 0.92,
                'impact_magnitude' => 92,
                'data_sensitivity' => 95,
                'action_reversibility' => 15,
                'color' => 'rose',
            ],
            [
                'name' => 'Ambiguous Intent Escalation',
                'intent_confidence' => 0.25,
                'impact_magnitude' => 30,
                'data_sensitivity' => 25,
                'action_reversibility' => 80,
                'color' => 'rose',
            ],
        ];

        return view('fuzzy.simulator', [
            'initial' => $initial,
            'presets' => $presets,
        ]);
    }

    public function evaluate(Request $request, MamdaniFuzzyService $fuzzy): JsonResponse
    {
        $validated = $request->validate([
            'intent_confidence' => ['required', 'numeric', 'min:0', 'max:1'],
            'impact_magnitude' => ['required', 'numeric', 'min:0', 'max:100'],
            'data_sensitivity' => ['required', 'numeric', 'min:0', 'max:100'],
            'action_reversibility' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $result = $fuzzy->evaluate(
            (float) $validated['intent_confidence'],
            (float) $validated['impact_magnitude'],
            (float) $validated['data_sensitivity'],
            (float) $validated['action_reversibility'],
        );

        return response()->json($result);
    }
}
