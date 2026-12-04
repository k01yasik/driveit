<?php

namespace App\Providers;

use App\Services\FriendService;
use App\Services\Interfaces\FriendServiceInterface;
use Illuminate\Support\ServiceProvider;

class FriendServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FriendServiceInterface::class, FriendService::class);
    }
}
