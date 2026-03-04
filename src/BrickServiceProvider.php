<?php

declare(strict_types=1);

namespace AndreBhas\Brick;

use AndreBhas\Brick\Brick\Providers\BrickServiceProvider as CoreBrickServiceProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Package entry point service provider.
 *
 * This class is the one registered via Laravel's auto-discovery
 * in composer.json. It delegates all real logic to the internal
 * BrickServiceProvider.
 */
class BrickServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(CoreBrickServiceProvider::class);
    }
}
