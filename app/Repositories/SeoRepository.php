<?php

namespace App\Repositories;

use App\Repositories\Interfaces\SeoRepositoryInterface;
use App\Seo;

class SeoRepository implements SeoRepositoryInterface
{
    public function getSeoData(string $name): array
    {
        return Seo::where('route_name', $name)->firstOrFail()->toArray();
    }

    public function getAllData(): array
    {
        return Seo::all()->toArray();
    }

    public function getSeoById(int $id): array
    {
        return Seo::findOrFail($id)->toArray();
    }

    public function store(string $route, string $title, string $description): bool
    {
        $seo = new Seo;
        $seo->route_name = $route;
        $seo->title = $title;
        $seo->description = $description;
        return $seo->save();
    }

    public function update(int $seoId, string $title, string $description): bool
    {
        $seo = Seo::findOrFail($seoId);

        $seo->title = $title;
        $seo->description = $description;

        return $seo->save();
    }

    public function delete(int $id): void
    {
        Seo::findOrFail($id)->deleteOrFail();
    }
}
