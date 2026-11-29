<?php

namespace App\Repositories;

use App\Repositories\Interfaces\RipRepositoryInterface;
use App\Rip;

class RipRepository implements RipRepositoryInterface
{
    public function store(int $userId): void
    {
        Rip::firstOrCreate(['user_id' => $userId], ['rip_date' => now()]);
    }

    public function delete(int $userId): void
    {
        Rip::where('user_id', $userId)->first()?->deleteOrFail();
    }
}
