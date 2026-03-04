<?php

declare(strict_types=1);

namespace Bricks\Hotel\Repositories;

use Bricks\Hotel\Models\Hotel;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository interface for Hotel entity.
 */
interface HotelRepositoryInterface
{
    public function all(): Collection;

    public function find(int $id): ?Hotel;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Hotel;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}
