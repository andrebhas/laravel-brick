<?php

declare(strict_types=1);

namespace Bricks\Hotel\Services;

use Bricks\Hotel\Models\Hotel;
use Bricks\Hotel\Repositories\HotelRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Domain service for Hotel business logic.
 */
class HotelService
{
    public function __construct(
        protected readonly HotelRepositoryInterface $repository,
    ) {}

    public function getAll(): Collection
    {
        return $this->repository->all();
    }

    public function findById(int $id): ?Hotel
    {
        return $this->repository->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Hotel
    {
        return $this->repository->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): bool
    {
        return $this->repository->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }
}
