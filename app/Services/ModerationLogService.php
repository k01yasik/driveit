<?php

declare(strict_types=1);

namespace App\Services;

use App\ModerationLog;
use App\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Единый журнал действий модераторов и администраторов.
 */
class ModerationLogService
{
    /**
     * @param array<string, mixed> $details
     */
    public function log(string $action, ?Model $subject = null, ?User $moderator = null, array $details = []): void
    {
        if (! app(SettingsService::class)->get('security.log_admin', true)) {
            return;
        }

        ModerationLog::create([
            'moderator_id' => $moderator?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'details' => $details !== [] ? $details : null,
        ]);
    }
}
