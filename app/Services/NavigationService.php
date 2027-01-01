<?php

namespace App\Services;

use App\Models\ActionRequest;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class NavigationService
{
    /**
     * Side bar menu of one user, and the item the current page belongs to.
     *
     * @return array{navigation: array<string, list<array<string, mixed>>>, currentNav: array<string, mixed>|null}
     */
    public function for(?User $user): array
    {
        if (! $user) {
            return ['navigation' => [], 'currentNav' => null];
        }

        $navigation = [];
        $current = null;

        foreach ($this->sections($user) as $section => $items) {
            foreach ($items as $item) {
                $item['section'] = $section;
                $item['active'] = Route::is($item['match']);
                $navigation[$section][] = $item;

                if ($item['active']) {
                    $current = $item;
                }
            }
        }

        return ['navigation' => $navigation, 'currentNav' => $current];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function sections(User $user): array
    {
        $roster = $this->item('Shift Roster', 'shifts.index', 'shifts.*', 'calendar');
        $policies = $this->item('Policies', 'policies.index', 'policies.*', 'book');
        $telegram = $this->item('Telegram Alerts', 'telegram.index', 'telegram.*', 'send');
        $chat = $this->item('Ask ALORA', 'chat.index', 'chat.*', 'chat');

        if ($user->isStaff()) {
            return [
                'Main' => [$this->item('My Dashboard', 'dashboard', 'dashboard', 'home'), $chat],
                'My Work' => [$this->item('My Requests', 'requests.index', 'requests.*', 'inbox'), $roster],
                'Help' => [$policies, $telegram],
            ];
        }

        $requests = $this->item('Requests', 'requests.index', 'requests.*', 'inbox', StaffRequest::reviewableBy($user)->count());
        $people = [
            $this->item('Employees', 'employees.index', 'employees.*', 'users'),
            $roster,
            $this->item('Attendance', 'attendance.index', 'attendance.*', 'clock'),
            $this->item('Departments', 'departments.index', 'departments.*', 'building'),
        ];
        $emails = $this->item('Email Outbox', 'emails.index', 'emails.*', 'mail');

        if ($user->isManager()) {
            return [
                'Main' => [$this->item('Team Dashboard', 'dashboard', 'dashboard', 'home'), $chat, $requests],
                'My Team' => $people,
                'Help' => [$policies, $emails, $telegram],
            ];
        }

        $pendingActions = ActionRequest::whereIn('status', ActionRequest::PENDING_STATUSES)->count();

        return [
            'Main' => [$this->item('HR Dashboard', 'dashboard', ['dashboard', 'actions.*'], 'home', $pendingActions), $chat, $requests],
            'People' => $people,
            'Pay' => [
                $this->item('Payroll', 'payroll.index', 'payroll.*', 'wallet'),
                $this->item('Statutory Rates', 'statutory-rates.index', 'statutory-rates.*', 'percent'),
            ],
            'System' => [
                $policies,
                $emails,
                $this->item('Audit Logs', 'audit.index', 'audit.*', 'shield'),
                $this->item('Fuzzy Simulator', 'fuzzy.index', 'fuzzy.*', 'sliders'),
                $telegram,
            ],
        ];
    }

    /**
     * @param  string|list<string>  $match
     * @return array{label: string, route: string, match: string|list<string>, icon: string, badge: int}
     */
    private function item(string $label, string $route, string|array $match, string $icon, int $badge = 0): array
    {
        return compact('label', 'route', 'match', 'icon', 'badge');
    }
}
