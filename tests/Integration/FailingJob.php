<?php

namespace Tests\Integration;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

/** Задача, которая всегда падает: проверяет, что провал попадает в failed_jobs. */
class FailingJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        throw new RuntimeException('Тестовый провал задачи: проверяем запись в failed_jobs.');
    }
}
