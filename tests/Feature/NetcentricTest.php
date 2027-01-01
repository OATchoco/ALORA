<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class NetcentricTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-06 10:00:00'));
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();

        $this->staff = User::where('email', 'staff@alora.demo')->firstOrFail();
        $this->manager = User::where('email', 'manager@alora.demo')->firstOrFail();
    }

    public function test_gemini_turns_free_wording_into_a_checked_request(): void
    {
        $this->fakeGemini($this->fields(['intent' => 'leave', 'leave_category' => 'annual', 'start_date' => '2027-01-15', 'end_date' => '2027-01-15', 'reason' => 'kenduri']));

        $this->chat($this->staff, 'boleh tak saya off Jumaat minggu depan, ada kenduri')
            ->assertJsonPath('response.status', 'request_submitted')
            ->assertJsonPath('response.understood_by', 'Gemini');

        $request = StaffRequest::latest('id')->firstOrFail();
        $this->assertSame(['2027-01-15', 'Kenduri', 'ai_chat'], [$request->start_date->toDateString(), $request->reason, $request->input_channel]);
        Http::assertSent(fn (Request $sent) => $sent['store'] === false && $sent->hasHeader('x-goog-api-key', 'test-key'));
    }

    public function test_gemini_cannot_get_past_the_role_check(): void
    {
        $this->fakeGemini($this->fields(['intent' => 'salary_lookup', 'person' => 'Ahmad']));

        $this->chat($this->staff, 'berapa Ahmad dapat sebulan')->assertJsonPath('response.status', 'rbac_blocked');
    }

    public function test_the_rules_take_over_when_gemini_fails(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $this->chat($this->staff, 'I want to apply annual leave on 15 January 2027 due to family matters')
            ->assertJsonPath('response.status', 'request_submitted')
            ->assertJsonPath('response.understood_by', 'Built-in rules');
        $this->chat($this->staff, 'What is the annual leave policy?')->assertJsonPath('response.status', 'allowed');
        // Each message tries the model and its backup once, then stops
        Http::assertSentCount(4);
    }

    public function test_the_backup_model_answers_when_the_first_is_busy(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'high demand']], 503)
            ->push(['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($this->fields(['intent' => 'other']))]]]]])]);

        $this->chat($this->staff, 'hai')->assertJsonPath('response.understood_by', 'Gemini');

        Http::assertSent(fn (Request $sent) => $sent['model'] === config('services.gemini.backup_model'));
    }

    public function test_emails_go_to_the_hr_inbox_and_a_resend_never_uses_an_old_address(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'array', 'username' => 'sender', 'password' => 'secret'], 'mail.alora_notify_email' => 'hr-inbox@example.com']);

        $this->chat($this->staff, 'I want to apply annual leave on '.today()->addWeeks(2)->nextWeekday()->format('j F Y').' due to family matters')->assertJsonPath('response.status', 'request_submitted');
        $emailLog = EmailLog::latest('id')->firstOrFail();
        $this->assertSame(['hr-inbox@example.com', 'sent'], [$emailLog->recipient_email, $emailLog->delivery_status]);

        $emailLog->update(['recipient_email' => 'old-inbox@example.com']);
        $this->actingAs(User::where('email', 'admin@alora.demo')->firstOrFail())->post(route('emails.resend', $emailLog))->assertSessionHas('status');

        $this->assertSame('hr-inbox@example.com', $emailLog->fresh()->recipient_email);
        $recipients = Mail::mailer('smtp')->getSymfonyTransport()->messages()->map(fn ($message) => $message->getEnvelope()->getRecipients()[0]->getAddress())->unique()->values()->all();
        $this->assertSame(['hr-inbox@example.com'], $recipients);
    }

    public function test_older_logged_emails_move_to_the_hr_inbox(): void
    {
        config(['mail.alora_notify_email' => 'hr-inbox@example.com']);
        $values = ['recipient_name' => 'HR Admin', 'subject' => 'Leave', 'mailer_driver' => 'smtp', 'delivery_status' => 'sent'];
        $old = EmailLog::create([...$values, 'recipient_email' => 'personal@example.com', 'body_html' => '<p>To personal@example.com</p>', 'body_text' => 'To personal@example.com', 'error_message' => 'Add MAIL_PASSWORD in .env to deliver live to personal@example.com.']);
        $current = EmailLog::create([...$values, 'recipient_email' => 'hr-inbox@example.com', 'body_html' => '<p>Unchanged</p>', 'body_text' => 'Unchanged']);

        (require database_path('migrations/2027_01_02_025134_move_logged_emails_to_the_hr_inbox.php'))->up();
        (require database_path('migrations/2027_01_02_025457_remove_the_old_address_from_email_log_errors.php'))->up();

        $this->assertSame(['hr-inbox@example.com', '<p>To hr-inbox@example.com</p>', 'To hr-inbox@example.com', 'sent'], array_values($old->fresh()->only(['recipient_email', 'body_html', 'body_text', 'delivery_status'])));
        $this->assertStringNotContainsString('personal@example.com', $old->fresh()->toJson());
        $this->assertSame('<p>Unchanged</p>', $current->fresh()->body_html);
    }

    public function test_policy_answers_use_only_permitted_policies(): void
    {
        $this->fakeGemini(
            $this->fields(['intent' => 'policy_question', 'search_terms' => ['annual leave', 'salary band']]),
            ['answer' => 'Cuti tahunan ialah 14 hari.', 'used_codes' => ['POL-AL-01', 'POL-COMP-01']]
        );

        $this->chat($this->staff, 'terangkan cuti tahunan')
            ->assertJsonPath('response.message', 'Cuti tahunan ialah 14 hari.')
            ->assertJsonCount(1, 'response.citations');

        Http::assertNotSent(fn (Request $sent) => str_contains($sent->body(), 'POL-COMP-01'));
        $this->assertTrue(AuditLog::latest('id')->firstOrFail()->metadata['written_by_gemini']);
    }

    public function test_hr_only_policies_are_never_sent_to_gemini(): void
    {
        $this->fakeGemini($this->fields(['intent' => 'policy_question', 'search_terms' => ['salary', 'band', 'compensation']]));

        $response = $this->chat(User::where('email', 'admin@alora.demo')->firstOrFail(), 'Explain the salary band');

        $this->assertStringContainsString('POL-COMP-01', $response->json('response.message'));
        Http::assertSentCount(1);
    }

    public function test_a_telegram_chat_is_linked_once_and_receives_alerts_without_the_reason(): void
    {
        $this->fakeTelegram();

        $link = $this->actingAs($this->manager)->post(route('telegram.connect'))->assertSessionHas('telegram_link')->getSession()->get('telegram_link');
        $code = str_replace('https://t.me/alora_test_bot?start=', '', $link);

        $this->telegram("/start {$code}", 'wrong')->assertForbidden();
        $this->telegram("/start {$code}")->assertOk();
        $this->assertSame('777', $this->manager->fresh()->telegram_chat_id);

        // The code does not work a second time
        $this->telegram("/start {$code}", null, 888)->assertOk();
        $this->assertSame('777', $this->manager->fresh()->telegram_chat_id);

        $this->submitLeave();
        Http::assertSent(fn (Request $sent) => str_ends_with($sent->url(), '/sendMessage')
            && $sent['chat_id'] === '777'
            && str_contains($sent['text'], '#SR-')
            && ! str_contains($sent['text'], 'Hospital visit'));

        $this->telegram('/stop')->assertOk();
        $this->assertNull($this->manager->fresh()->telegram_chat_id);
    }

    public function test_an_expired_telegram_link_is_refused(): void
    {
        $this->fakeTelegram();
        $link = $this->actingAs($this->manager)->post(route('telegram.connect'))->getSession()->get('telegram_link');
        $this->travel(16)->minutes();

        $this->telegram('/start '.str_replace('https://t.me/alora_test_bot?start=', '', $link))->assertOk();

        $this->assertNull($this->manager->fresh()->telegram_chat_id);
    }

    public function test_a_request_is_saved_when_telegram_is_down(): void
    {
        config(['services.telegram.bot_token' => 'test-token']);
        Http::fake(['api.telegram.org/*' => Http::failedConnection()]);
        $this->manager->forceFill(['telegram_chat_id' => '777'])->save();

        $this->submitLeave();

        $this->assertDatabaseHas('app_notifications', ['user_id' => $this->manager->id, 'type' => 'request_submitted']);
    }

    public function test_the_notification_poll_shows_only_the_users_own_new_alerts(): void
    {
        $before = $this->actingAs($this->manager)->getJson(route('notifications.poll'))->assertOk()->json('version');

        $this->submitLeave();

        $after = $this->actingAs($this->manager)->getJson(route('notifications.poll'))->assertOk();
        $this->assertNotSame($before, $after->json('version'));
        $this->assertStringContainsString('Aisyah Binti Rahman', $after->json('banner'));
        $this->assertStringNotContainsString('Aisyah Binti Rahman', $this->actingAs($this->staff)->getJson(route('notifications.poll'))->json('bell'));

        AppNotification::where('user_id', $this->manager->id)->update(['is_read' => true]);
        $this->assertSame('', trim($this->actingAs($this->manager)->getJson(route('notifications.poll'))->json('banner')));
    }

    public function test_pages_open_without_any_keys(): void
    {
        $this->actingAs($this->staff)->get(route('telegram.index'))->assertOk()->assertSee('Not set up yet');
        $this->actingAs($this->manager)->get(route('dashboard'))->assertOk()->assertDontSee('Human HR');
        $this->telegram('/start x')->assertForbidden();
        auth()->logout();
        $this->getJson(route('notifications.poll'))->assertUnauthorized();
    }

    private function submitLeave(): void
    {
        $this->actingAs($this->staff)->post(route('requests.store'), [
            'request_type' => 'leave', 'leave_category' => 'annual', 'start_date' => '2027-01-12', 'end_date' => '2027-01-12', 'reason' => 'Hospital visit',
        ])->assertSessionHasNoErrors();
    }

    private function chat(User $user, string $prompt): TestResponse
    {
        return $this->actingAs($user)->postJson(route('chat.send'), ['prompt' => $prompt])->assertOk();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function fields(array $values): array
    {
        return [...['leave_category' => 'none', 'start_date' => '', 'end_date' => '', 'overtime_hours' => 0, 'person' => '', 'department' => 'none', 'reason' => '', 'search_terms' => []], ...$values];
    }

    /**
     * @param  array<string, mixed>  ...$answers
     */
    private function fakeGemini(array ...$answers): void
    {
        config(['services.gemini.key' => 'test-key']);
        $sequence = Http::sequence();

        foreach ($answers as $answer) {
            $sequence->push(['status' => 'completed', 'steps' => [
                ['type' => 'thought'],
                ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($answer)]]],
            ]]);
        }

        Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);
    }

    private function fakeTelegram(): void
    {
        config(['services.telegram.bot_token' => 'test-token']);
        Http::fake([
            '*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'alora_test_bot']]),
            'api.telegram.org/*' => Http::response(['ok' => true]),
        ]);
    }

    private function telegram(string $text, ?string $secret = null, int $chatId = 777): TestResponse
    {
        return $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => $chatId, 'type' => 'private'], 'text' => $text]], [
            'X-Telegram-Bot-Api-Secret-Token' => $secret ?? hash_hmac('sha256', 'telegram-webhook', (string) config('app.key')),
        ]);
    }
}
