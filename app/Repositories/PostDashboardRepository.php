<?php

namespace App\Repositories;

use App\Repositories\Interfaces\PostDashboardRepositoryInterface;
use Illuminate\Support\Facades\DB;
use App\Post;

class PostDashboardRepository implements PostDashboardRepositoryInterface
{
    public function getPostDashboard(): array
    {
        [$year, $month] = match (DB::connection()->getDriverName()) {
            'sqlite' => ["CAST(strftime('%Y', date_published) AS INTEGER)", "CAST(strftime('%m', date_published) AS INTEGER)"],
            'pgsql' => ['EXTRACT(YEAR FROM date_published)', 'EXTRACT(MONTH FROM date_published)'],
            default => ['YEAR(date_published)', 'MONTH(date_published)'],
        };

        return Post::query()->published()
            ->selectRaw("$year AS year, $month AS month, COUNT(*) AS count")
            ->whereNotNull('posts.date_published')
            ->groupByRaw("$year, $month")
            ->orderBy('year')->orderBy('month')
            ->toBase()->get()
            ->map(fn ($row): array => ['year' => (int) $row->year, 'month' => (int) $row->month, 'count' => (int) $row->count])
            ->all();
    }
}
