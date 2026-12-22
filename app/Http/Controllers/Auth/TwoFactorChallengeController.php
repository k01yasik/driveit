<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use App\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('two_factor.user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', ['seo' => ['title' => 'Подтверждение входа', 'description' => '']]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('two_factor.user_id');
        if (! $userId) {
            return redirect()->route('login');
        }

        $request->validate(['code' => ['required', 'string', 'max:64']]);
        $key = 'two-factor:' . $userId;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Слишком много попыток. Попробуйте позже.']);
        }

        $user = User::query()->find($userId);
        if ($user === null || ! $this->twoFactor->isEnabled($user)) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.remember']);

            return redirect()->route('login');
        }

        if (! $this->twoFactor->verifyForUser($user, (string) $request->input('code'))) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['code' => 'Неверный код подтверждения.']);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $request->session()->forget('two_factor.user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended($this->redirectPath());
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(['two_factor.user_id', 'two_factor.remember']);

        return redirect()->route('login');
    }

    private function redirectPath(): string
    {
        return property_exists($this, 'redirectTo') && $this->redirectTo ? $this->redirectTo : '/';
    }
}