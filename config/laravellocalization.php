<?php

return [
    'supportedLocales' => [
        'ar' => [
            'name' => 'Arabic',
            'script' => 'Arab',
            'native' => 'العربية',
            'regional' => 'ar_EG',
        ],
        'en' => [
            'name' => 'English',
            'script' => 'Latn',
            'native' => 'English',
            'regional' => 'en_US',
        ],
    ],

    // Keep false so Arabic (default) always renders on `/` even when the visitor's browser UI is in English.
    'useAcceptLanguageHeader' => false,

    // Serve Arabic cleanly on `/` and English on `/en`.
    'hideDefaultLocaleInURL' => true,

    'localesOrder' => ['ar', 'en'],

    'localesMapping' => [],

    'utf8suffix' => env('LARAVELLOCALIZATION_UTF8SUFFIX', '.UTF-8'),

    // Never localize Admin Dashboard (strictly Arabic), health checks, or SEO machine routes.
    'urlsIgnored' => ['/admin', '/admin/*', '/up', '/sitemap.xml', '/robots.txt'],

    'httpMethodsIgnored' => ['POST', 'PUT', 'PATCH', 'DELETE'],
];
