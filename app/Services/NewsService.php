<?php

namespace App\Services;

use App\Repositories\Interfaces\NewsRepositoryInterface;
use App\DTO\NewsCollection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class NewsService
{
    public function __construct(
        private NewsRepositoryInterface $newsRepository
    ) {
    }

    public function create(array $data, int $userId): array
    {
        $data['image_path'] ??= '';
        $data['is_published'] ??= false;
        $data['slug'] = Str::limit(Str::slug($data['title']), 145, '').'-'.Str::uuid();
        $data['user_id'] = $userId;
        $data['views'] = 0;
        if ($data['is_published']) {
            $data['date_published'] ??= now();
        }

        return $this->newsRepository->create($this->withContentFields($data));
    }

    public function update(int $id, array $data): bool
    {
        if (array_key_exists('image_path', $data)) {
            $data['image_path'] ??= '';
        }

        return $this->newsRepository->update($id, $this->withContentFields($data));
    }

    public function delete(int $id): bool
    {
        return $this->newsRepository->delete($id);
    }

    public function togglePublish(int $id): bool
    {
        return $this->newsRepository->togglePublish($id);
    }

    public function getAdminNews(int $perPage = 15): LengthAwarePaginator
    {
        return $this->newsRepository->getAdminNews($perPage);
    }

    private function withContentFields(array $data): array
    {
        $data['name'] = $data['title'];
        $data['caption'] = $data['description'];

        return $data;
    }

    public function getLastNews(int $limit = 10): NewsCollection
    {
        return $this->newsRepository->getLastNews($limit);
    }

    public function getPaginatedNews(int $perPage = 15): LengthAwarePaginator
    {
        return $this->newsRepository->getPaginatedNews($perPage);
    }
}
