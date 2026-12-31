<?php

namespace App\Services;

use App\Models\ActionRequest;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Tells people about actions that wait for them, in ALORA and on Telegram.
 */
class ActionAlertService
{
    public function __construct(private readonly TelegramService $telegram) {}

    /**
     * Human-only actions go to every HR Admin. Other drafts go to the department manager as well.
     */
    public function waitingForReview(ActionRequest $action): void
    {
        $reviewers = User::where('role', User::ROLE_HR_ADMIN)->get();
        $manager = $action->department?->manager;

        if ($action->autonomy_tier < 3) {
            $reviewers = $reviewers->push($manager)->filter()->unique('id')->where('id', '!=', $action->requested_by_user_id);
        }

        $this->notify($reviewers, $action, 'action_waiting', $action->autonomy_tier === 3 ? 'Escalation: your decision is needed' : 'Draft waiting for approval');
    }

    public function decided(ActionRequest $action): void
    {
        AppNotification::where('type', 'action_waiting')
            ->where('is_read', false)
            ->where('action_url', $this->url($action))
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    public function rolledBack(ActionRequest $action, User $by): void
    {
        $this->notify(collect([$action->requestedBy])->filter()->where('id', '!=', $by->id), $action, 'action_rolled_back', "Rolled back by {$by->name}");
    }

    /**
     * @param  Collection<int, User>  $people
     */
    private function notify(Collection $people, ActionRequest $action, string $type, string $title): void
    {
        foreach ($people as $person) {
            AppNotification::create([
                'user_id' => $person->id,
                'type' => $type,
                'title' => $title,
                'message' => "Action #{$action->id} · {$action->title} · Risk {$action->risk_score}/100",
                'action_url' => $this->url($action),
                'metadata' => ['action_request_id' => $action->id],
            ]);

            // Names and salary totals stay inside ALORA
            $this->telegram->send($person, $title, "Action #{$action->id} · ".str_replace('_', ' ', $action->action_type)." · Risk {$action->risk_score}/100", route('actions.show', $action));
        }
    }

    private function url(ActionRequest $action): string
    {
        return route('actions.show', $action, false);
    }
}
