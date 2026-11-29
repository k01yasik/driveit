<?php

namespace App\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

class RipObserver implements ShouldHandleEventsAfterCommit
{
    public function created(): void
    {
        foreach (['all-users', 'unbanned-users', 'verified-users', 'unverified-users', 'banned-users'] as $key) {
            Cache::forget($key);
        }
    }

    public function deleted(): void
    {
        $this->created();
    }
}
