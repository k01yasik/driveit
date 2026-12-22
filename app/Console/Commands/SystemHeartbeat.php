<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SystemHeartbeat extends Command
{
    protected $signature = 'system:heartbeat';

    protected $description = 'Отметить работу планировщика (используется в разделе «Состояние системы»)';

    public function handle(): int
    {
        Cache::forever('system.scheduler_last_run', now()->toIso8601String());

        return self::SUCCESS;
    }
}
