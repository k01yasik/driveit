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

    /**
     * @return array{title:string,description:string}
     */
    public function templatesFor(string $type): array
    {
        $defaults = \App\SeoTemplate::defaultTemplates($type);

        try {
            $row = \App\SeoTemplate::query()->where('type', $type)->first();
        } catch (\Throwable) {
            $row = null;
        }

        if ($row === null) {
            return $defaults;
        }

        return [
            'title' => $row->title_template !== '' ? (string) $row->title_template : $defaults['title'],
            'description' => $row->description_template !== null && $row->description_template !== ''
                ? (string) $row->description_template
                : $defaults['description'],
        ];
    }

    /**
     * @param array<string, string> $vars
     * @return array{title:string,description:string}
     */
    public function renderTemplate(string $type, array $vars): array
    {
        $templates = $this->templatesFor($type);
        $rendered = [];

        foreach ($templates as $field => $template) {
            $text = (string) preg_replace_callback(
                '/\{([a-z_]+)\}/u',
                static fn (array $match): string => array_key_exists($match[1], $vars) ? (string) $vars[$match[1]] : $match[0],
                $template
            );
            $rendered[$field] = trim($text);
        }

        return $rendered;
    }

    /**
     * @param array<string, mixed> $post
     * @return array{title:string,description:string}
     */
    public function forPost(array $post): array
    {
        $typeSlug = $post['rd_type_slug'] ?? null;
        $type = $typeSlug === 'journal' ? 'journal' : ($typeSlug === 'routes' ? 'route' : ($typeSlug === 'articles' ? 'post' : 'post'));
        $siteName = (string) app(\App\Services\SettingsService::class)->get('general.site_name', config('app.name'));
        $carName = isset($post['car']) && is_array($post['car'])
            ? trim(((string) ($post['car']['make'] ?? '')) . ' ' . ((string) ($post['car']['model'] ?? '')))
            : '';

        return $this->renderTemplate($type, [
            'post_title' => (string) ($post['title'] ?? $post['name'] ?? ''),
            'post_name' => (string) ($post['name'] ?? ''),
            'post_description' => (string) ($post['description'] ?? ''),
            'category_name' => (string) ($post['rd_category'] ?? $post['rd_type'] ?? ''),
            'car_name' => $carName,
            'region' => (string) ($post['rd_route_region'] ?? ''),
            'site_name' => $siteName,
        ]);
    }

    /**
     * @return array{title:string,description:string}
     */
    public function forCategory(string $displayName, string $slug, int $page = 1): array
    {
        $siteName = (string) app(\App\Services\SettingsService::class)->get('general.site_name', config('app.name'));

        return $this->renderTemplate('category', [
            'category_display' => $displayName,
            'category_slug' => $slug,
            'page' => (string) $page,
            'page_suffix' => $page > 1 ? ' — страница ' . $page : '',
            'page_sentence' => $page > 1 ? ' Страница ' . $page . '.' : '',
            'site_name' => $siteName,
        ]);
    }

    /**
     * @param array<string, mixed> $seo
     * @return array{title:string,description:string}
     */
    public function forProfile(string $username, array $seo): array
    {
        $siteName = (string) app(\App\Services\SettingsService::class)->get('general.site_name', config('app.name'));

        return $this->renderTemplate('profile', [
            'username' => $username,
            'base_title' => (string) ($seo['title'] ?? ''),
            'base_description' => (string) ($seo['description'] ?? ''),
            'site_name' => $siteName,
        ]);
    }

    /**
     * @param array<string, mixed> $seo
     * @return array{title:string,description:string}
     */
    public function forPagination(array $seo, int $page): array
    {
        $siteName = (string) app(\App\Services\SettingsService::class)->get('general.site_name', config('app.name'));

        return $this->renderTemplate('pagination', [
            'base_title' => (string) ($seo['title'] ?? ''),
            'base_description' => (string) ($seo['description'] ?? ''),
            'page' => (string) $page,
            'page_suffix' => $page > 1 ? ' — страница ' . $page : '',
            'page_sentence' => $page > 1 ? ' Страница ' . $page . '.' : '',
            'site_name' => $siteName,
        ]);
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

        $indexable = (bool) ($seo['is_indexable'] ?? true);
        $followable = (bool) ($seo['is_followable'] ?? true);
        if (! $indexable || ! $followable) {
            $seo['robots'] = ($indexable ? 'index' : 'noindex') . ',' . ($followable ? 'follow' : 'nofollow');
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