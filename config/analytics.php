<?php

return [

    /*
     * The GA4 property ID of which you want to display data.
     */
    'property_id' => env('ANALYTICS_PROPERTY_ID'),

    /*
     * Идентификаторы счётчиков, которые раньше были вшиты в шаблоны жёстко.
     * Значения по умолчанию — продовые, поэтому прод работает без правок .env;
     * окружение, где статистика не нужна (staging), гасит их пустыми
     * ANALYTICS_GTM_ID / ANALYTICS_GA_ID и тогда теги не рендерятся вовсе.
     */
    'gtm_id' => env('ANALYTICS_GTM_ID', 'GTM-KRG3CV2'),
    'ga_id' => env('ANALYTICS_GA_ID', 'UA-149570604-1'),

    /*
     * Path to the client secret json file. Take a look at the README of this package
     * to learn how to get this file. You can also pass the credentials as an array
     * instead of a file path.
     */
    'service_account_credentials_json' => env('ANALYTICS_CREDENTIALS_PATH', storage_path('app/analytics/service-account-credentials.json')),

    /*
     * The amount of minutes the Google API responses will be cached.
     * If you set this to zero, the responses won't be cached at all.
     */
    'cache_lifetime_in_minutes' => 60 * 24,

    /*
     * Here you may configure the "store" that the underlying Google_Client will
     * use to store it's data.  You may also add extra parameters that will
     * be passed on setCacheConfig (see docs for google-api-php-client).
     *
     * Optional parameters: "lifetime", "prefix"
     */
    'cache' => [
        'store' => 'file',
    ],
];
