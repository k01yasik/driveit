<?php

namespace App\Observers;

use App\Repositories\CachedSeoRepository;
use App\Seo;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class SeoObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(Seo $seo): void
    {
        CachedSeoRepository::invalidate($seo->route_name);
    }

    public function deleted(Seo $seo): void
    {
        $this->saved($seo);
    }
}
