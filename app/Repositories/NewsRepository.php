<?php

namespace App\Repositories;

use App\Repositories\Interfaces\NewsRepositoryInterface;
use App\DTO\NewsCollection;
use App\News;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class NewsRepository implements NewsRepositoryInterface
{
    public function getLastNews(int $limit = 10): NewsCollection
    {
        $news = News::published()->with('user')
            ->orderByDesc('date_published')->orderByDesc('id')
            ->limit($limit)
            ->get();
            
        return new NewsCollection($news->toArray());
    }

    public function getPaginatedNews(int $perPage = 15): LengthAwarePaginator
    {
        return News::published()
            ->orderByDesc('date_published')->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getAdminNews(int $perPage): LengthAwarePaginator
    {
        return News::latest('id')->paginate($perPage);
    }

    public function create(array $data): array
    {
        $news = News::create($data);
        return $news->toArray();
    }

    public function update(int $id, array $data): bool
    {
        return DB::transaction(function () use ($id, $data): bool {
            $news = News::lockForUpdate()->findOrFail($id)->fill($data);

            return $news->is_published ? $news->publish() : $news->save();
        }, 3);
    }

    public function delete(int $id): bool
    {
        $news = News::findOrFail($id);
        return $news->delete();
    }

    public function togglePublish(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $news = News::lockForUpdate()->findOrFail($id);

            return $news->is_published ? $news->unpublish() : $news->publish();
        }, 3);
    }
}
