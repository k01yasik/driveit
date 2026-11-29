<?php

namespace App\Services;


use App\Repositories\Interfaces\RipRepositoryInterface;

class RipService
{
    public function __construct(private readonly RipRepositoryInterface $ripRepository)
    {
    }

    public function store(int $userId): void
    {
        $this->ripRepository->store($userId);
    }

    public function delete(int $userId): void
    {
        $this->ripRepository->delete($userId);
    }
}