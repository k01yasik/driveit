<?php

namespace App\Services;

use App\Repositories\Interfaces\PostDashboardRepositoryInterface;
use Illuminate\Support\Collection;

class PostDashboardService
{
    public function __construct(private readonly PostDashboardRepositoryInterface $postDashboardRepository)
    {
    }

    public function getPostDashboard(): Collection
    {
        return collect($this->postDashboardRepository->getPostDashboard());
    }
}
