<?php

namespace App\Console\Commands;

use App\Post;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class SyncScheduledPostsToSearch extends Command
{
    protected $signature = 'posts:sync-scheduled-search';

    protected $description = 'Index posts whose publication date has arrived';

    public function handle(): int
    {
        $key = 'scheduled-post-search-cursor:'.config('scout.driver').':'.(new Post())->searchableAs();
        $until = now();
        $since = Cache::get($key);

        Post::published()->whereNotNull('posts.date_published')
            ->when($since !== null, fn ($posts) => $posts->where('posts.date_published', '>', $since))
            ->where('posts.date_published', '<=', $until)
            ->chunkById(500, function (Collection $posts): void {
                $posts->searchableSync();
            });

        Cache::forever($key, $until->toDateTimeString());

        return self::SUCCESS;
    }
}
