<?php

namespace App\Http\Controllers;

use App\Services\TelegramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TelegramController extends Controller
{
    public function __construct(private readonly TelegramService $telegram) {}

    public function index(Request $request): View
    {
        return view('telegram.index', [
            'isConfigured' => $this->telegram->isConfigured(),
            'isConnected' => filled($request->user()->telegram_chat_id),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $link = $this->telegram->createLink($request->user());

        return $link
            ? redirect()->route('telegram.index')->with('telegram_link', $link)
            : redirect()->route('telegram.index')->with('error', 'Telegram could not be reached, or the bot token is not valid. Please try again.');
    }

    public function test(Request $request): RedirectResponse
    {
        $sent = $this->telegram->send($request->user(), 'ALORA test alert', 'Your Telegram alerts are working.', route('dashboard'));

        return redirect()->route('telegram.index')->with($sent ? 'status' : 'error', $sent ? 'Test alert sent to Telegram.' : 'The test alert was not delivered.');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $this->telegram->disconnect($request->user());

        return redirect()->route('telegram.index')->with('status', 'Telegram alerts are off.');
    }

    /**
     * Called by Telegram, not by a signed-in user.
     */
    public function webhook(Request $request): Response
    {
        abort_unless($this->telegram->isValidSecret($request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        $this->telegram->handleUpdate($request->all());

        return response()->noContent(200);
    }
}
