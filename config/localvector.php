<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Engine Connection
    |--------------------------------------------------------------------------
    |
    | URL and API key of the running LocalVector engine.
    |
    */

    'url' => env('LOCALVECTOR_URL', 'http://localhost:8787'),

    'api_key' => env('LOCALVECTOR_API_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeout & Retries
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('LOCALVECTOR_TIMEOUT', 10),

    'max_retries' => (int) env('LOCALVECTOR_MAX_RETRIES', 3),

    /*
    |--------------------------------------------------------------------------
    | Default Index
    |--------------------------------------------------------------------------
    |
    | Used as the fallback index name when a model does not specify one
    | explicitly via `$localvectorIndex`.
    |
    */

    'default_index' => env('LOCALVECTOR_DEFAULT_INDEX', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Queue Indexing
    |--------------------------------------------------------------------------
    |
    | When true, model upsert/delete operations are dispatched to the Laravel
    | queue instead of running synchronously during the HTTP request.
    |
    */

    'queue' => (bool) env('LOCALVECTOR_QUEUE', false),

    'queue_connection' => env('LOCALVECTOR_QUEUE_CONNECTION', null),

    /*
    |--------------------------------------------------------------------------
    | Default Search Mode
    |--------------------------------------------------------------------------
    |
    | hybrid | semantic | keyword
    |
    */

    'default_mode' => env('LOCALVECTOR_DEFAULT_MODE', 'hybrid'),

    /*
    |--------------------------------------------------------------------------
    | Scout Integration
    |--------------------------------------------------------------------------
    |
    | To use LocalVector as your Scout engine, set SCOUT_DRIVER=localvector
    | in your .env. Then use the Searchable trait on models as normal.
    |
    */

    'scout' => [
        'driver' => 'localvector',
    ],

];
