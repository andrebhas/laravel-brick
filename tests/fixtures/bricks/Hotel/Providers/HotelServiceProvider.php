<?php

declare(strict_types=1);

namespace Bricks\Hotel\Providers;

use Bricks\Hotel\Models\Hotel;
use Bricks\Hotel\Repositories\HotelRepositoryInterface;
use Bricks\Hotel\Repositories\EloquentHotelRepository;
use Bricks\Hotel\Services\HotelService;
use Illuminate\Support\ServiceProvider;

/**
 * Service Provider for the Hotel module.
 *
 * Registers module-specific bindings and dependencies.
 */
class HotelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            HotelRepositoryInterface::class,
            EloquentHotelRepository::class
        );
    }

    public function boot(): void
    {
        //
    }
}
