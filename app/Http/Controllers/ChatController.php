<?php

namespace App\Http\Controllers;

use App\Services\AloraAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $history = $request->session()->get('chat_history', []);

        $leaveDate = today()->addWeek()->nextWeekday()->format('j F Y');
        $quickPrompts = [
            [
                'label' => 'Apply Leave',
                'prompt' => "I want to apply annual leave on {$leaveDate} due to family matters",
                'badge' => 'All Roles',
                'color' => 'emerald',
            ],
            [
                'label' => 'Claim Overtime',
                'prompt' => 'I want to claim 2 hours overtime for yesterday because of stock count',
                'badge' => 'All Roles',
                'color' => 'emerald',
            ],
            [
                'label' => 'Swap Shift',
                'prompt' => "Swap my shift on {$leaveDate} with Tan Wei Ming",
                'badge' => 'All Roles',
                'color' => 'emerald',
            ],
            [
                'label' => 'Annual Leave Policy (Public RAG)',
                'prompt' => 'What is the annual leave policy?',
                'badge' => 'All Roles',
                'color' => 'slate',
            ],
            [
                'label' => 'Baki Cuti Saya',
                'prompt' => 'Berapa baki cuti tahunan saya?',
                'badge' => 'All Roles',
                'color' => 'slate',
            ],
            [
                'label' => 'Kiraan OT',
                'prompt' => 'Macam mana kiraan OT untuk hari biasa, hari rehat dan cuti umum?',
                'badge' => 'All Roles',
                'color' => 'slate',
            ],
            [
                'label' => "Ahmad's Salary (Pre-Retrieval RBAC Test)",
                'prompt' => "Show me Ahmad's salary",
                'badge' => 'HR Admin Only',
                'color' => 'rose',
            ],
            [
                'label' => 'Schedule Operations Shifts',
                'prompt' => "Schedule next week's shifts for Operations",
                'badge' => 'HR Admin Only',
                'color' => 'emerald',
            ],
            [
                'label' => 'Record Leave + Reschedule',
                'prompt' => "On {$leaveDate} Tan Wei Ming will take an annual leave, redo the scheduling for that day",
                'badge' => 'HR Admin Only',
                'color' => 'emerald',
            ],
            [
                'label' => 'Cancel Leave + Refund',
                'prompt' => "Cancel the leave for Tan Wei Ming on {$leaveDate} and reschedule the shift",
                'badge' => 'HR Admin Only',
                'color' => 'emerald',
            ],
            [
                'label' => 'Check Attendance Anomalies',
                'prompt' => 'Check attendance anomalies for Operations',
                'badge' => 'HR Admin Only',
                'color' => 'amber',
            ],
            [
                'label' => 'Draft Monthly Payroll',
                'prompt' => 'Draft payroll for this month',
                'badge' => 'HR Admin Only',
                'color' => 'rose',
            ],
        ];

        return view('chat.index', [
            'history' => $history,
            'quickPrompts' => $quickPrompts,
        ]);
    }

    public function send(Request $request, AloraAgentService $agent): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:500'],
        ]);

        $response = $agent->handlePrompt($request->user(), $validated['prompt']);

        $entry = [
            'id' => uniqid('msg_', true),
            'timestamp' => now()->format('H:i:s'),
            'prompt' => $validated['prompt'],
            'response' => $response,
        ];

        $history = $request->session()->get('chat_history', []);
        $history[] = $entry;
        $request->session()->put('chat_history', array_slice($history, -25));

        if ($request->expectsJson()) {
            return response()->json($entry);
        }

        return redirect()->route('chat.index');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('chat_history');

        return redirect()->route('chat.index')->with('status', 'Chat conversation cleared.');
    }
}
