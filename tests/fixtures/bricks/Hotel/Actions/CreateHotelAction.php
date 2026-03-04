<?php

declare(strict_types=1);

namespace Bricks\Hotel\Actions;

use Bricks\Hotel\Models\Hotel;
use Bricks\Hotel\Repositories\HotelRepositoryInterface;

/**
 * Action: CreateHotel
 *
 * Handles the use case of creating a new Hotel entity.
 */
class CreateHotelAction
{
    public function __construct(
        protected readonly HotelRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Hotel
    {
        return $this->repository->create($data);
    }
}
