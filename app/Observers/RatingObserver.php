<?php

namespace App\Observers;

use App\Repositories\CachedPostRepository;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class RatingObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(): void
    {
        CachedPostRepository::invalidateListings();
    }

    public function deleted(): void
    {
        $this->saved();
    }
}
