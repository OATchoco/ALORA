<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;

/**
 * Turns a chat sentence (English or Malay) into the same fields the request form sends.
 */
class StaffRequestPromptParser
{
    private const MONTHS = [
        'januari' => 'january', 'februari' => 'february', 'mac' => 'march', 'mei' => 'may', 'jun' => 'june',
        'julai' => 'july', 'ogos' => 'august', 'oktober' => 'october', 'disember' => 'december',
    ];

    private const MONTH_PATTERN = '(january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|jul|aug|sept|sep|oct|nov|dec)';

    /**
     * @return array{data: array<string, mixed>, missing: string|null}|null Null when the prompt is not a request.
     */
    public function parse(User $user, string $prompt): ?array
    {
        $text = mb_strtolower(trim($prompt));

        // Questions such as "how do I apply for leave?" belong to the policy Q&A.
        if (preg_match('/^(what|how|why|when|who|which|apa|apakah|bagaimana|macam mana|berapa|bila|siapa)\b/', $text)) {
            return null;
        }

        // Cancelling, or asking about a balance or policy, is not a new request. The reason may still contain such words.
        $command = preg_split('/\b(?:due to|because|sebab|kerana|reason)\b/', $text)[0];

        if (preg_match('/\b(cancel|batal\w*|withdraw|revoke|undo|balance|baki|policy|polisi|encashment)\b/', $command)) {
            return null;
        }

        $asks = preg_match('/\b(apply|applying|request|submit|claim|mohon|memohon|tuntut|minta|nak|i want|i need|can i|want to)\b/', $text) === 1;

        if ($asks && preg_match('/\b(overtime|ot|kerja lebih masa)\b/', $text)) {
            return $this->overtime($prompt, $text);
        }

        if (preg_match('/\b(swap|tukar|exchange)\b/', $text) && preg_match('/\b(shifts?|syif)\b/', $text)) {
            return $this->swap($user, $prompt, $text);
        }

        $isLeave = preg_match('/\b(leave|cuti|mc)\b/', $text) === 1;
        $isRosterCommand = preg_match('/\b(redo|reschedul\w*|scheduling|roster)\b/', $text) === 1;

        return $asks && $isLeave && ! $isRosterCommand ? $this->leave($prompt, $text) : null;
    }

    /**
     * The same result as parse(), from the fields Gemini read in the sentence. Missing fields fall back to the rules.
     *
     * @param  array<string, mixed>  $fields
     * @return array{data: array<string, mixed>, missing: string|null}
     */
    public function fromFields(User $user, string $prompt, array $fields): array
    {
        $text = mb_strtolower(trim($prompt));
        $result = match ($fields['intent']) {
            'overtime_claim' => $this->overtime($prompt, $text, $fields),
            'shift_swap' => $this->swap($user, $prompt, $text, $fields),
            default => $this->leave($prompt, $text, $fields),
        };

        if ($fields['reason'] !== '') {
            $result['data']['reason'] = mb_substr(ucfirst($fields['reason']), 0, 255);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return list<Carbon>
     */
    private function datesFrom(string $text, array $fields): array
    {
        return array_values(array_filter([$fields['start_date'] ?? null, $fields['end_date'] ?? null])) ?: $this->dates($text);
    }

    /**
     * Every date in the sentence, in the order written. A date without a year means the closest sensible year.
     *
     * @return list<Carbon>
     */
    public function dates(string $text): array
    {
        $text = mb_strtolower($text);

        foreach (self::MONTHS as $malay => $english) {
            $text = preg_replace('/\b'.$malay.'\b/', $english, $text);
        }

        $month = self::MONTH_PATTERN;
        $year = '(?:,?\s+(20\d{2}))?';

        // "20-22 january 2027" becomes "20 january 2027 to 22 january 2027".
        $text = preg_replace_callback(
            '/\b(\d{1,2})(?:st|nd|rd|th)?\s*(?:-|to|until|hingga|sampai)\s*(\d{1,2})(?:st|nd|rd|th)?\s+'.$month.$year.'\b/',
            fn (array $m) => trim("{$m[1]} {$m[3]} ".($m[4] ?? '')).' to '.trim("{$m[2]} {$m[3]} ".($m[4] ?? '')),
            $text
        );

        $pattern = '/\b(?:'
            .'(?<iso>20\d{2}-\d{1,2}-\d{1,2})'
            .'|(?<dmy>\d{1,2}[\/-]\d{1,2}[\/-]20\d{2})'
            .'|(?<day>\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+)?(?<month>'.trim($month, '()').')(?:,?\s+(?<year>20\d{2}))?'
            .'|(?<month2>'.trim($month, '()').')\s+(?<day2>\d{1,2})(?:st|nd|rd|th)?(?:,?\s+(?<year2>20\d{2}))?'
            .'|(?<relative>today|tomorrow|yesterday|hari ini|esok|semalam)'
            .')\b/';

        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        return array_values(array_filter(array_map(fn (array $m) => $this->toDate($m), $matches)));
    }

    /**
     * How many different employees the text could mean. A full name or code counts as one person.
     */
    public function countNamedEmployees(string $text): int
    {
        $text = mb_strtolower($text);
        $employees = Employee::all();
        $exact = $employees->filter(fn (Employee $employee) => str_contains($text, mb_strtolower($employee->full_name)) || str_contains($text, mb_strtolower($employee->employee_code)));

        if ($exact->isNotEmpty()) {
            return $exact->count();
        }

        $named = $employees->filter(fn (Employee $employee) => collect(preg_split('/\s+/', mb_strtolower($employee->full_name)))
            ->contains(fn (string $word) => strlen($word) >= 4 && ! in_array($word, ['binti', 'encik', 'puan'], true) && preg_match('/\b'.preg_quote($word, '/').'\b/', $text) === 1));

        return max(1, $named->count());
    }

    public function isFullName(string $text, Employee $employee): bool
    {
        $text = mb_strtolower($text);

        return str_contains($text, mb_strtolower($employee->full_name)) || str_contains($text, mb_strtolower($employee->employee_code));
    }

    /**
     * A day and month as written, not a word such as "tomorrow" or "next Friday".
     */
    public function hasExactDate(string $text): bool
    {
        return $this->dates(preg_replace('/\b(today|tomorrow|yesterday|hari ini|esok|semalam)\b/', '', mb_strtolower($text))) !== [];
    }

    public function findEmployee(string $text, ?int $exceptId = null): ?Employee
    {
        $text = mb_strtolower($text);
        $ignored = ['bin', 'binti', 'encik', 'puan', 'a/l', 'a/p'];
        $employees = Employee::with('department')->orderBy('employee_code')->get()->where('id', '!=', $exceptId);

        foreach ($employees as $employee) {
            if (str_contains($text, mb_strtolower($employee->full_name)) || str_contains($text, mb_strtolower($employee->employee_code))) {
                return $employee;
            }
        }

        foreach ([2, 1] as $wordCount) {
            foreach ($employees as $employee) {
                $words = array_values(array_filter(
                    preg_split('/\s+/', mb_strtolower($employee->full_name)) ?: [],
                    fn (string $word) => strlen($word) >= ($wordCount === 1 ? 4 : 3) && ! in_array($word, $ignored, true)
                ));

                for ($i = 0; $i <= count($words) - $wordCount; $i++) {
                    $name = implode(' ', array_slice($words, $i, $wordCount));

                    if (preg_match('/\b'.preg_quote($name, '/').'\b/', $text)) {
                        return $employee;
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{data: array<string, mixed>, missing: string|null}
     */
    private function leave(string $prompt, string $text, array $fields = []): array
    {
        $dates = $this->datesFrom($text, $fields);
        $category = match (true) {
            in_array($fields['leave_category'] ?? '', ['annual', 'sick', 'unpaid'], true) => $fields['leave_category'],
            preg_match('/\b(unpaid|tanpa gaji)\b/', $text) === 1 => 'unpaid',
            preg_match('/\b(sick|medical|mc|sakit)\b/', $text) === 1 => 'sick',
            default => 'annual',
        };

        return $this->result([
            'request_type' => StaffRequest::TYPE_LEAVE,
            'leave_category' => $category,
            'start_date' => isset($dates[0]) ? $dates[0]->toDateString() : null,
            'end_date' => isset($dates[0]) ? ($dates[1] ?? $dates[0])->toDateString() : null,
            'reason' => $this->reason($prompt),
        ], $dates === [] ? 'Which date do you need? Example: "I want to apply annual leave on '.today()->addWeek()->format('j F Y').' due to family matters".' : null);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{data: array<string, mixed>, missing: string|null}
     */
    private function overtime(string $prompt, string $text, array $fields = []): array
    {
        // Overtime is always claimed afterwards, so "28 December" written in January means last month.
        $dates = array_map(fn (Carbon $date) => $date->gt(today()->addMonths(6)) ? $date->subYear() : $date, $this->datesFrom($text, $fields));
        preg_match('/\b(\d+(?:\.\d+)?)\s*(?:hours?|hrs?|h|jam)\b/', $text, $hours);
        $hours[1] = ($fields['overtime_hours'] ?? 0) ?: ($hours[1] ?? null);
        $isComplete = $dates !== [] && isset($hours[1]) && (float) $hours[1] >= 0.5 && (float) $hours[1] <= 12;

        return $this->result([
            'request_type' => StaffRequest::TYPE_OVERTIME,
            'start_date' => isset($dates[0]) ? $dates[0]->toDateString() : null,
            'overtime_hours' => isset($hours[1]) ? (float) $hours[1] : null,
            'reason' => $this->reason($prompt),
        ], $isComplete ? null : 'Please give the date and the hours (0.5 to 12). Example: "I want to claim 2 hours overtime for yesterday because of stock count".');
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array{data: array<string, mixed>, missing: string|null}
     */
    private function swap(User $user, string $prompt, string $text, array $fields = []): array
    {
        $employee = $user->employee;
        $colleague = $employee ? $this->findEmployee(trim($text.' '.($fields['person'] ?? '')), $employee->id) : null;
        $dates = $this->datesFrom($text, $fields);
        $missing = null;
        $own = $other = null;

        if (! $colleague || $dates === []) {
            $missing = 'Please give your shift date and your colleague\'s name. Example: "Swap my shift on '.today()->addWeek()->format('j F Y').' with Tan Wei Ming".';
        } else {
            $own = $this->shift($employee->id, $dates[0]);
            $other = $this->shift($colleague->id, $dates[1] ?? $dates[0]);

            if (! $own || ! $other) {
                $missing = (! $own ? 'You have' : "{$colleague->full_name} has").' no scheduled shift on '.(! $own ? $dates[0] : ($dates[1] ?? $dates[0]))->format('d M Y').'. Please check the roster.';
            }
        }

        return $this->result([
            'request_type' => StaffRequest::TYPE_SHIFT_SWAP,
            'target_shift_id' => $own?->id,
            'swap_with_shift_id' => $other?->id,
            'reason' => $this->reason($prompt),
        ], $missing);
    }

    private function shift(int $employeeId, Carbon $date): ?Shift
    {
        return Shift::where('employee_id', $employeeId)
            ->whereDate('shift_date', $date->toDateString())
            ->whereIn('status', ['scheduled', 'swapped'])
            ->where('is_rest_day', false)
            ->first();
    }

    private function reason(string $prompt): string
    {
        if (preg_match('/\b(?:due to|because of|because|sebab|kerana|reason:?)\s+(.+)$/iu', trim($prompt), $match)) {
            return mb_substr(ucfirst(trim($match[1], " \t\n\r.,!?")), 0, 255) ?: 'Submitted through AI chat';
        }

        return 'Submitted through AI chat';
    }

    /**
     * @param  array<string, string|null>  $match
     */
    private function toDate(array $match): ?Carbon
    {
        if ($match['relative'] !== null) {
            return match ($match['relative']) {
                'tomorrow', 'esok' => today()->addDay(),
                'yesterday', 'semalam' => today()->subDay(),
                default => today(),
            };
        }

        if ($match['iso'] !== null) {
            [$year, $month, $day] = array_map('intval', explode('-', $match['iso']));
        } elseif ($match['dmy'] !== null) {
            [$day, $month, $year] = array_map('intval', preg_split('/[\/-]/', $match['dmy']));
        } else {
            $day = (int) ($match['day'] ?? $match['day2']);
            $month = Carbon::parse('1 '.($match['month'] ?? $match['month2']).' 2000')->month;
            $givenYear = $match['year'] ?? $match['year2'];
            $year = $givenYear ? (int) $givenYear : today()->year;

            // "20 January" written in December means next January, while "18 December" stays last week.
            if (! $givenYear && checkdate($month, $day, $year)) {
                $date = Carbon::create($year, $month, $day)->startOfDay();
                $year += $date->lt(today()->subMonths(6)) ? 1 : 0;
            }
        }

        return checkdate($month, $day, $year) ? Carbon::create($year, $month, $day)->startOfDay() : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{data: array<string, mixed>, missing: string|null}
     */
    private function result(array $data, ?string $missing): array
    {
        return ['data' => $data, 'missing' => $missing];
    }
}
