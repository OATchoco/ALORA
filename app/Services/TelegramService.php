<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends alerts to a user's own Telegram chat. Decisions are still made inside ALORA.
 */
class TelegramService
{
    private const LINK_MINUTES = 15;

    public function isConfigured(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    /**
     * Point the bot at this site and return a one-time link that ties a Telegram chat to the user.
     */
    public function createLink(User $user): ?string
    {
        $username = $this->call('getMe')?->json('result.username');
        $webhook = $this->call('setWebhook', [
            'url' => route('telegram.webhook'),
            'secret_token' => $this->webhookSecret(),
            'allowed_updates' => ['message'],
        ]);

        if (! $username || ! $webhook?->json('ok')) {
            return null;
        }

        $code = Str::random(40);
        $user->forceFill([
            'telegram_link_hash' => hash('sha256', $code),
            'telegram_link_expires_at' => now()->addMinutes(self::LINK_MINUTES),
        ])->save();

        return "https://t.me/{$username}?start={$code}";
    }

    public function disconnect(User $user): void
    {
        $user->forceFill(['telegram_chat_id' => null, 'telegram_link_hash' => null, 'telegram_link_expires_at' => null])->save();
    }

    public function isValidSecret(?string $secret): bool
    {
        return $this->isConfigured() && hash_equals($this->webhookSecret(), (string) $secret);
    }

    /**
     * @param  array<string, mixed>  $update
     */
    public function handleUpdate(array $update): void
    {
        $chatId = data_get($update, 'message.chat.id');
        $text = trim((string) data_get($update, 'message.text'));

        if (! $chatId || data_get($update, 'message.chat.type') !== 'private') {
            return;
        }

        if (preg_match('/^\/start ([A-Za-z0-9]{40})$/', $text, $match)) {
            $this->connect((string) $chatId, $match[1]);

            return;
        }

        $user = User::where('telegram_chat_id', (string) $chatId)->first();

        if ($user && $text === '/stop') {
            $this->disconnect($user);
            $this->message((string) $chatId, 'Alerts are off. You can connect again from ALORA.');

            return;
        }

        $this->message((string) $chatId, $user
            ? "This chat receives ALORA alerts for {$user->name}. Send /stop to turn them off. Requests are handled in ALORA: ".url('/')
            : 'This chat is not connected. Sign in to ALORA, open Telegram Alerts and choose Connect Telegram.');
    }

    public function send(User $user, string $title, string $details, ?string $url = null): bool
    {
        if (! $this->isConfigured() || ! $user->telegram_chat_id) {
            return false;
        }

        $response = $this->message($user->telegram_chat_id, implode("\n", array_filter([$title, $details, $url])));

        // 403 means the user blocked the bot
        if ($response?->status() === 403) {
            $this->disconnect($user);
        }

        return (bool) $response?->json('ok');
    }

    private function connect(string $chatId, string $code): void
    {
        $user = User::where('telegram_link_hash', hash('sha256', $code))->where('telegram_link_expires_at', '>', now())->first();

        if (! $user) {
            $this->message($chatId, 'This link has expired. Please choose Connect Telegram in ALORA again.');

            return;
        }

        // One chat follows one account, so connecting another demo role moves the alerts to it
        User::where('telegram_chat_id', $chatId)->update(['telegram_chat_id' => null]);
        $user->forceFill(['telegram_chat_id' => $chatId, 'telegram_link_hash' => null, 'telegram_link_expires_at' => null])->save();

        AppNotification::create([
            'user_id' => $user->id,
            'type' => 'telegram_connected',
            'title' => 'Telegram connected',
            'message' => 'New alerts will also be sent to your Telegram chat.',
            'action_url' => route('telegram.index', [], false),
        ]);
        $this->message($chatId, "Connected to ALORA as {$user->name} ({$user->roleLabel()}). You will receive alerts here.");
    }

    private function message(string $chatId, string $text): ?Response
    {
        return $this->call('sendMessage', ['chat_id' => $chatId, 'text' => $text, 'link_preview_options' => ['is_disabled' => true]]);
    }

    private function webhookSecret(): string
    {
        return hash_hmac('sha256', 'telegram-webhook', (string) config('app.key'));
    }

    /**
     * The bot token is part of the address, so exception messages are never logged.
     *
     * @param  array<string, mixed>  $data
     */
    private function call(string $method, array $data = []): ?Response
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::connectTimeout(4)->timeout(8)
                ->post('https://api.telegram.org/bot'.config('services.telegram.bot_token').'/'.$method, $data);
        } catch (\Throwable $e) {
            Log::warning("Telegram {$method} is unreachable.", ['exception' => $e::class]);

            return null;
        }

        if ($response->failed()) {
            Log::warning("Telegram {$method} failed.", ['status' => $response->status(), 'reason' => $response->json('description')]);
        }

        return $response;
    }
}
