<?php

declare(strict_types=1);

namespace Bricks\Hotel\Repositories;

use Bricks\Hotel\Models\Hotel;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of the Hotel repository.
 */
class EloquentHotelRepository implements HotelRepositoryInterface
{
    public function __construct(
        protected readonly Hotel $model,
    ) {}

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function find(int $id): ?Hotel
    {
        return $this->model->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Hotel
    {
        return $this->model->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): bool
    {
        $record = $this->find($id);

        if (! $record) {
            return false;
        }

        return $record->update($data);
    }

    public function delete(int $id): bool
    {
        $record = $this->find($id);

        if (! $record) {
            return false;
        }

        return (bool) $record->delete();
    }
}
