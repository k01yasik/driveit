<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    // Раньше было ['*'] на всех путях вместе с supports_credentials = true:
    // проверено на живом сервере — в ответе на чужой Origin возвращался этот же
    // Origin и Access-Control-Allow-Credentials: true. Фронтенд у приложения
    // same-origin, поэтому CORS ему не нужен вовсе; разрешаем только свои домены
    // и только реально используемые пути (Sanctum csrf-cookie + API).
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => ['https://driveit.site', 'https://www.driveit.site'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With', 'X-XSRF-TOKEN'],

    'exposed_headers' => false,

    // Кеширование preflight-запросов браузером (было выключено).
    'max_age' => 3600,

    'supports_credentials' => true,

];