<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Notifications\NotificationDigest;
use App\Services\SettingsService;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendNotificationDigest extends Command
{
    protected $signature = 'notifications:digest {--force : Отправить сводку сейчас, без проверки времени}';

    protected $description = 'Ежедневная или еженедельная сводка уведомлений по расписанию из настроек';

    public function handle(SettingsService $settings): int
    {
        $frequency = (string) $settings->get('notifications.frequency', 'daily');
        if ($frequency === 'instant' && ! $this->option('force')) {
            return self::SUCCESS;
        }

        $timezone = match ((string) $settings->get('notifications.timezone', 'msk')) {
            'ekb' => 'Asia/Yekaterinburg',
            'nsk' => 'Asia/Novosibirsk',
            default => 'Europe/Moscow',
        };
        $now = now($timezone);

        if (! $this->option('force')) {
            $sendTime = (string) $settings->get('notifications.send_time', '09:00');
            if ($now->format('H:i') !== $sendTime) {
                return self::SUCCESS;
            }
            if ($frequency === 'weekly' && $now->dayOfWeek !== 1) {
                return self::SUCCESS;
            }
        }

        $days = $frequency === 'weekly' ? 7 : 1;
        $sent = 0;

        User::query()->whereNotNull('email')->chunkById(100, function ($users) use ($days, $now, &$sent): void {
            foreach ($users as $user) {
                $notifications = $user->unreadNotifications()
                    ->where('created_at', '>=', now()->subDays($days))
                    ->orderByDesc('created_at')
                    ->limit(20)
                    ->get();
                if ($notifications->isEmpty()) {
                    continue;
                }

                $cacheKey = 'notifications:digest:' . $user->id . ':' . $now->toDateString();
                if (! Cache::add($cacheKey, 1, 86400)) {
                    continue;
                }

                $lines = $notifications->map(function ($notification): string {
                    $title = (string) ($notification->data['title'] ?? 'Уведомление');
                    $date = $notification->created_at?->format('d.m H:i');

                    return $date ? $title . ' (' . $date . ')' : $title;
                })->all();

                $user->notify(new NotificationDigest($lines, $days === 7 ? 'за неделю' : 'за сутки'));
                $sent++;
            }
        });

        $this->info('Отправлено сводок: ' . $sent);

        return self::SUCCESS;
    }
}
