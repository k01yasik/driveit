<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\MaintenanceReminder;
use App\Notifications\MaintenanceDue;
use App\User;
use Illuminate\Console\Command;

/**
 * Уведомления о подошедшем ТО. Напоминания не порождают событий — их «наступание»
 * вычисляется запросом (scope due), поэтому раз в сутки проходит эта команда.
 */
class NotifyDueMaintenanceReminders extends Command
{
    protected $signature = 'notifications:maintenance-due';

    protected $description = 'Создаёт уведомления владельцам машин с подошедшим техобслуживанием';

    public function handle(): int
    {
        $sent = 0;

        // У Car нет связи с владельцем: машину ищем в напоминании, владельца — по user_id.
        MaintenanceReminder::due()
            ->with('car')
            ->chunkById(100, function ($reminders) use (&$sent): void {
                foreach ($reminders as $reminder) {
                    $car = $reminder->car;
                    $owner = $car === null ? null : User::find($car->user_id);

                    if ($owner === null || $car === null || $this->alreadyNotified($owner, (int) $reminder->id)) {
                        continue;
                    }

                    $owner->notify(new MaintenanceDue($car, $reminder));
                    $sent++;
                }
            });

        $this->info('Уведомлений о ТО создано: ' . $sent);

        return self::SUCCESS;
    }

    /**
     * Пока уведомление по этому напоминанию не прочитано, второго не создаём:
     * ежедневный запуск не должен превращаться в спам.
     */
    private function alreadyNotified(User $owner, int $reminderId): bool
    {
        return $owner->notifications()
            ->where('type', MaintenanceDue::class)
            ->where('data->reminder_id', $reminderId)
            ->whereNull('read_at')
            ->exists();
    }
}
