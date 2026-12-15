<?php

use Monolog\Handler\StreamHandler;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that gets used when writing
    | messages to the logs. The name specified in this option should match
    | one of the channels defined in the "channels" configuration array.
    |
    */

    // Было 'stack' -> 'single': один неограниченно растущий файл с уровнем debug.
    // В проде LOG_CHANNEL=stderr, поэтому там проблемы не было, но дефолт был опасный.
    'default' => env('LOG_CHANNEL', 'daily'),

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Out of
    | the box, Laravel uses the Monolog PHP logging library. This gives
    | you a variety of powerful log handlers / formatters to utilize.
    |
    | Available Drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog",
    |                    "custom", "stack"
    |
    */

    'channels' => [
        'stack' => [
            'driver' => 'stack',
            // stderr — живой поток контейнера (docker logs), daily — файлы с ротацией
            // в shared storage: файлы нужны, чтобы разбирать инциденты задним числом.
            'channels' => ['stderr', 'daily'],
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'warning'),
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'warning'),
            'days' => env('LOG_DAILY_DAYS', 14),
        ],

        // Ошибки ответа Laravel в лог не пишет: HttpException и AuthorizationException
        // исключены из отчётов, поэтому 403/404/419/429 не оставляют следов. Складываем
        // их отдельным каналом, чтобы шум от ботов не мешал основному логу.
        'http' => [
            'driver' => 'daily',
            'path' => storage_path('logs/http.log'),
            'level' => env('LOG_HTTP_LEVEL', 'info'),
            'days' => env('LOG_HTTP_DAYS', 7),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => 'Laravel Log',
            'emoji' => ':boom:',
            'level' => 'critical',
        ],

        'stderr' => [
            'driver' => 'monolog',
            'handler' => StreamHandler::class,
            'level' => env('LOG_LEVEL', 'warning'),   // было не задано -> канал писал debug
            'with' => [
                'stream' => 'php://stderr',
            ],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'warning'),
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'warning'),
        ],
    ],

];
