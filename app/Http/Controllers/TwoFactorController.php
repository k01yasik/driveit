<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function show(Request $request): View
    {
        $user = $request->user();
        $pending = ! $this->twoFactor->isEnabled($user) ? $this->twoFactor->pendingSecret($user) : null;

        return view('user.two-factor', [
            'seo' => ['title' => 'Двухфакторная аутентификация', 'description' => ''],
            'user' => $user,
            'enabled' => $this->twoFactor->isEnabled($user),
            'pendingSecret' => $pending,
            'otpauthUrl' => $pending ? $this->twoFactor->otpauthUrl($user, $pending) : null,
            'recoveryCodes' => session('two_factor_recovery_codes', []),
            'required' => $this->twoFactor->requiredForRole($user),
        ]);
    }

    public function setup(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($this->twoFactor->isEnabled($user)) {
            return redirect()->route('user.two-factor', ['username' => $request->user()->username]);
        }

        $secret = $this->twoFactor->generateSecret();
        $this->twoFactor->storePendingSecret($user, $secret);

        return redirect()->route('user.two-factor', ['username' => $request->user()->username])->with('status', 'Отсканируйте QR-код или введите секрет в приложении.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:16']]);
        $user = $request->user();

        if (! $this->twoFactor->confirm($user, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Неверный код. Проверьте время на устройстве.']);
        }

        $codes = $this->twoFactor->regenerateRecoveryCodes($user);

        return redirect()->route('user.two-factor', ['username' => $request->user()->username])
            ->with('status', 'Двухфакторная аутентификация включена.')
            ->with('two_factor_recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:64']]);
        $user = $request->user();

        if (! $this->twoFactor->verifyForUser($user, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Неверный код.']);
        }

        $this->twoFactor->disable($user);

        return redirect()->route('user.two-factor', ['username' => $request->user()->username])->with('status', 'Двухфакторная аутентификация отключена.');
    }

    public function recoveryCodes(Request $request): RedirectResponse
    {
        $codes = $this->twoFactor->regenerateRecoveryCodes($request->user());

        return redirect()->route('user.two-factor', ['username' => $request->user()->username])
            ->with('status', 'Резервные коды перегенерированы.')
            ->with('two_factor_recovery_codes', $codes);
    }
}