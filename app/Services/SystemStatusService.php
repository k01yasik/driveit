<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SystemStatusService
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $dbOk = false;
        $dbError = null;
        try {
            DB::select('select 1');
            $dbOk = true;
        } catch (\Throwable $exception) {
            $dbError = $exception->getMessage();
        }

        $cacheOk = false;
        try {
            Cache::put('system:status:ping', 'ok', 10);
            $cacheOk = Cache::get('system:status:ping') === 'ok';
        } catch (\Throwable) {
            $cacheOk = false;
        }

        $queueConnection = (string) config('queue.default', 'sync');
        $queuePending = null;
        $queueError = null;
        try {
            if ($queueConnection === 'redis') {
                $queueName = (string) config('queue.connections.redis.queue', 'default');
                $queuePending = (int) Redis::connection()->llen('queues:' . $queueName);
            } elseif ($queueConnection === 'database' && Schema::hasTable('jobs')) {
                $queuePending = DB::table('jobs')->count();
            } elseif ($queueConnection === 'sync') {
                $queuePending = 0;
            }
        } catch (\Throwable $exception) {
            $queueError = $exception->getMessage();
        }

        $failedJobs = null;
        try {
            if (Schema::hasTable('failed_jobs')) {
                $failedJobs = DB::table('failed_jobs')->count();
            }
        } catch (\Throwable) {
            $failedJobs = null;
        }

        $schedulerLastRun = Cache::get('system.scheduler_last_run');
        $schedulerOverdue = true;
        if (is_string($schedulerLastRun) && $schedulerLastRun !== '') {
            try {
                $schedulerOverdue = \Illuminate\Support\Carbon::parse($schedulerLastRun)->lt(now()->subMinutes(2));
            } catch (\Throwable) {
                $schedulerOverdue = true;
            }
        }

        $storageWritable = is_writable(storage_path()) && is_writable(storage_path('framework'));
        $publicStorage = public_path('storage');
        $publicStorageOk = is_link($publicStorage) || is_dir($publicStorage);

        $searchIndex = storage_path('posts.index');
        $searchIndexExists = is_file($searchIndex);

        $health = $this->settings->get('integrations.health', []);
        $release = basename(base_path());

        return [
            'app' => [
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
                'environment' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'timezone' => (string) config('app.timezone'),
                'url' => (string) config('app.url'),
                'release' => $release,
            ],
            'checks' => [
                ['key' => 'db', 'label' => 'База данных', 'ok' => $dbOk, 'value' => $dbOk ? 'Подключение есть' : 'Нет подключения', 'detail' => $dbError],
                ['key' => 'cache', 'label' => 'Кэш', 'ok' => $cacheOk, 'value' => $cacheOk ? 'Запись/чтение работают' : 'Ошибка записи', 'detail' => null],
                ['key' => 'storage', 'label' => 'Хранилище', 'ok' => $storageWritable, 'value' => $storageWritable ? 'storage доступен для записи' : 'storage недоступен для записи', 'detail' => null],
                ['key' => 'public_storage', 'label' => 'Публичные файлы', 'ok' => $publicStorageOk, 'value' => $publicStorageOk ? 'public/storage на месте' : 'Нет public/storage', 'detail' => null],
                ['key' => 'search', 'label' => 'Поисковый индекс', 'ok' => $searchIndexExists, 'value' => $searchIndexExists ? 'posts.index найден' : 'Индекс не построен', 'detail' => null],
            ],
            'queue' => [
                'connection' => $queueConnection,
                'pending' => $queuePending,
                'failed' => $failedJobs,
                'error' => $queueError,
            ],
            'scheduler' => [
                'last_run' => is_string($schedulerLastRun) ? $schedulerLastRun : null,
                'overdue' => $schedulerOverdue,
                'tasks' => [
                    'posts:sync-scheduled-search — каждую минуту',
                    'notifications:digest — каждую минуту (время из настроек)',
                    'system:heartbeat — каждую минуту',
                    'notifications:maintenance-due — ежедневно 03:10',
                    'logs:prune — ежедневно 03:20',
                    'seo:write-robots — ежедневно 03:30',
                ],
            ],
            'integrations' => is_array($health) ? $health : [],
        ];
    }

    public function clearFailedJobs(): int
    {
        if (! Schema::hasTable('failed_jobs')) {
            return 0;
        }

        return DB::table('failed_jobs')->delete();
    }
}
