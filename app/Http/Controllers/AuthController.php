<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->forget('chat_history');

            return redirect()->intended(route('chat.index'));
        }

        return back()->withErrors([
            'email' => 'Invalid email or password. Try one of the 1-click Demo Login buttons below.',
        ])->onlyInput('email');
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:staff,manager,hr_admin,hr_admin_peer'],
        ]);

        $emailMap = [
            'staff' => 'staff@alora.demo',
            'manager' => 'manager@alora.demo',
            'hr_admin' => 'admin@alora.demo',
            'hr_admin_peer' => 'admin2@alora.demo',
        ];

        $user = User::where('email', $emailMap[$validated['role']])->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('chat_history');

        $target = $user->isHrAdmin() ? route('dashboard') : route('chat.index');

        return redirect($target)->with('status', "Signed in as {$user->name} ({$user->roleLabel()}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}
