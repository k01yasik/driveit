<?php

namespace App\Services;

use App\Repositories\Interfaces\SeoRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SeoService
{
    protected SeoRepositoryInterface $seoRepository;

    public function __construct(SeoRepositoryInterface $seoRepository)
    {
        $this->seoRepository = $seoRepository;
    }

    public function getSeoData(Request $request, ?string $suffix = null): array
    {
        $name = $this->getRouteName($request);

        $seo = $this->seoRepository->getSeoData($name);

        if (trim((string) ($seo['description'] ?? '')) === '') {
            $seo['description'] = (string) app(\App\Services\SettingsService::class)->get('general.site_description', '');
        }

        if ($suffix !== null) {
            $seo['title'] .= ' ' . $suffix;
            $seo['description'] .= ' ' . $suffix;
        }

        return $seo;
    }

    public function getAllData(): array
    {
        return $this->seoRepository->getAllData();
    }

    public function getSeoById(int $id): array
    {
        return $this->seoRepository->getSeoById($id);
    }

    public function store(string $route, string $title, string $description): bool
    {
        return $this->seoRepository->store($route, $title, $description);
    }

    public function getRouteName(Request $request): string
    {
        return $request->route()->getName();
    }

    public function update(int $seoId, string $title, string $description): bool
    {
        return $this->seoRepository->update($seoId, $title, $description);
    }

    public function delete(int $id): void
    {
        $this->seoRepository->delete($id);
    }
}