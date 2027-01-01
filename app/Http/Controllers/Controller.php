<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /**
     * Open the draft that an agent action made, or stay here when nothing waits for approval.
     *
     * @param  array<string, mixed>  $result
     */
    protected function afterAgentAction(array $result, ?RedirectResponse $whenDone = null): RedirectResponse
    {
        return match ($result['status']) {
            'tier2_draft_created', 'tier3_hitl_escalated' => redirect()->route('actions.show', $result['action_request_id'])->with('status', $result['message']),
            'tier1_auto_executed' => ($whenDone ?? back())->with('status', $result['message']),
            'policy_blocked' => back()->with('error', $result['message']),
            default => back()->with('status', $result['message']),
        };
    }
}
