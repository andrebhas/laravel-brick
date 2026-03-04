<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Modules Path
    |--------------------------------------------------------------------------
    |
    | This is the directory where all of your application's modules (bricks)
    | will be stored. By default, this is the "bricks" directory at the root
    | of your Laravel application.
    |
    */
    'modules_path' => base_path('bricks'),

    /*
    |--------------------------------------------------------------------------
    | Bridge Configuration
    |--------------------------------------------------------------------------
    |
    | The bridge allows modules to communicate with each other through a
    | structured internal gateway with middleware support.
    |
    */
    'bridge' => [

        /*
         | Whether the bridge system is enabled globally.
         */
        'enabled' => env('BRICK_BRIDGE_ENABLED', true),

        /*
         | Middleware applied to every synchronous bridge call.
         | Middleware is resolved via the Laravel service container.
         */
        'middlewares' => [
            \AndreBhas\Brick\Brick\Bridge\Middleware\LoggingMiddleware::class,
            \AndreBhas\Brick\Brick\Bridge\Middleware\CircuitBreakerMiddleware::class,
            // \AndreBhas\Brick\Brick\Bridge\Middleware\CacheMiddleware::class,
        ],

        /*
         | Per-module circuit breaker configuration.
         | If not specified, the default values below are used.
         |
         | 'ModuleName' => [
         |     'threshold' => 5,   // Failures before opening the circuit
         |     'timeout'   => 30,  // Seconds before attempting half-open
         |     'half_open_max_attempts' => 3,
         | ],
         */
        'circuit_breaker' => [
            'default' => [
                'threshold' => 5,
                'timeout'   => 30,
                'half_open_max_attempts' => 3,
            ],
        ],

        /*
         | The queue connection to use for async bridge calls.
         */
        'queue' => env('BRICK_BRIDGE_QUEUE', 'default'),

        /*
         | The cache store used for circuit breaker state and async results.
         */
        'cache_store' => env('BRICK_BRIDGE_CACHE', null), // null = default cache

        /*
         | Time-to-live (in seconds) for async result storage in cache.
         */
        'cache_ttl' => 3600,

    ],

    /*
    |--------------------------------------------------------------------------
    | Assets Publishing
    |--------------------------------------------------------------------------
    |
    | Configure where module frontend assets (JS, CSS, images) will be
    | published when using the `brick:publish-assets` command.
    |
    */
    'assets' => [

        /*
         | Method for publishing: 'copy' duplicates files, 'symlink' creates links.
         */
        'publish_method' => env('BRICK_ASSETS_METHOD', 'copy'),

        /*
         | The public directory where module assets will be published.
         */
        'public_path' => public_path('bricks'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Module Dependencies
    |--------------------------------------------------------------------------
    |
    | Control how module dependencies are handled when enabling modules.
    |
    */
    'dependencies' => [

        /*
         | When true, enabling a module will automatically enable its dependencies
         | if they are not already active.
         */
        'auto_enable' => env('BRICK_AUTO_ENABLE_DEPENDENCIES', false),

    ],

];
