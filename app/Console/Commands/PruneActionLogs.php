<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\ModerationLog;
use App\Services\SettingsService;
use Illuminate\Console\Command;

class PruneActionLogs extends Command
{
    protected $signature = 'logs:prune {--days= : Переопределить срок хранения}';

    protected $description = 'Удалить записи журнала действий старше срока хранения (security.log_retention)';

    public function handle(SettingsService $settings): int
    {
        $days = (int) ($this->option('days') ?: $settings->get('security.log_retention', 90));
        $days = max(1, $days);

        $deleted = ModerationLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info('Удалено записей журнала: ' . $deleted);

        return self::SUCCESS;
    }
}
