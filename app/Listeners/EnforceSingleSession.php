<?php

namespace App\Listeners;

use App\Services\SessionsService;
use App\Services\SettingsService;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;

class EnforceSingleSession
{
    public function __construct(
        private readonly SessionsService $sessions,
        private readonly SettingsService $settings,
    ) {
    }

    public function handle(Login $event): void
    {
        if ((bool) $this->settings->get('security.multi_device', true)) {
            return;
        }

        $request = app()->bound('request') ? app(Request::class) : null;
        $currentId = $request !== null && $request->hasSession() ? $request->session()->getId() : null;

        $this->sessions->destroyUserSessions((int) $event->user->getAuthIdentifier(), $currentId);
    }
}
