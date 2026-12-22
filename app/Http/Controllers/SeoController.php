<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeoStore;
use App\Http\Requests\SeoUpdate;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\AdminQuery;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SeoController extends Controller
{
    protected SeoService $seoService;
    protected UserService $userService;

    public function __construct(SeoService $seoService, UserService $userService)
    {
        $this->seoService = $seoService;
        $this->userService = $userService;
    }

    public function index(Request $request)
    {
        $seo = $this->pageSeo($request);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        $allSeo = $this->seoService->getAllData();

        $activeItem = $this->seoService->getRouteName($request);

        $allRows = $this->buildSeoRows($allSeo);
        $seoErrors = count(array_filter($allRows, static fn (array $row): bool => $row['meta_status'] !== 'filled'));

        $filters = AdminQuery::only($request, ['q', 'type', 'indexation', 'errors']);
        $q = $filters['q'] ?? '';
        $type = in_array($filters['type'] ?? '', ['home', 'content', 'service'], true) ? $filters['type'] : '';
        $indexation = in_array($filters['indexation'] ?? '', ['allowed', 'denied'], true) ? $filters['indexation'] : '';
        $errorsOnly = ($filters['errors'] ?? '') === '1';

        $rows = array_values(array_filter($allRows, function (array $row) use ($q, $type, $indexation, $errorsOnly): bool {
            if ($q !== '') {
                $haystack = implode(' ', [
                    (string) $row['name'],
                    (string) $row['path'],
                    (string) $row['route_name'],
                    (string) $row['title'],
                ]);
                if (mb_stripos($haystack, $q) === false) {
                    return false;
                }
            }
            if ($type !== '' && $this->seoRowType($row) !== $type) {
                return false;
            }
            if ($indexation === 'allowed' && ! $row['indexation_allowed']) {
                return false;
            }
            if ($indexation === 'denied' && $row['indexation_allowed']) {
                return false;
            }
            if ($errorsOnly && $row['meta_status'] === 'filled') {
                return false;
            }

            return true;
        }));

        $perPage = 6;
        $seoTotal = count($rows);
        $seoLastPage = max(1, (int) ceil($seoTotal / $perPage));
        $seoPage = max(1, (int) $request->query('page', 1));
        if ($seoTotal > 0 && $seoPage > $seoLastPage) {
            abort(404);
        }
        $seoRows = array_slice($rows, ($seoPage - 1) * $perPage, $perPage);

        $params = array_filter([
            'q' => $q,
            'type' => $type,
            'indexation' => $indexation,
            'errors' => $errorsOnly ? '1' : '',
        ], static fn ($value): bool => $value !== '' && $value !== null);
        $pageUrlPattern = AdminQuery::pagePattern(route('admin.seo'), $params);
        $firstPageUrl = AdminQuery::url(route('admin.seo'), $params);
        $errorsParams = $params;
        if ($errorsOnly) {
            unset($errorsParams['errors']);
        } else {
            $errorsParams['errors'] = '1';
        }
        $errorsUrl = AdminQuery::url(route('admin.seo'), $errorsParams);
        $hasFilters = $q !== '' || $type !== '' || $indexation !== '' || $errorsOnly;
        $resetUrl = route('admin.seo');

        return view('admin.seo.index', compact(
            'user', 'seo', 'allSeo', 'activeItem', 'seoRows', 'seoErrors', 'seoTotal', 'seoPage', 'seoLastPage',
            'q', 'type', 'indexation', 'errorsOnly', 'pageUrlPattern', 'firstPageUrl', 'errorsUrl', 'hasFilters', 'resetUrl'
        ));
    }

    /**
     * Тип страницы для фильтра SEO-таблицы.
     *
     * @param array<string, mixed> $row
     */
    private function seoRowType(array $row): string
    {
        $name = (string) ($row['name'] ?? '');

        if ($name === 'Главная') {
            return 'home';
        }

        if (in_array($name, ['Публикации', 'Категории', 'Бортжурналы', 'Маршруты', 'Статьи', 'Лучшее'], true)) {
            return 'content';
        }

        return 'service';
    }

    public function create(Request $request)
    {
        $seo = $this->pageSeo($request);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        return view('seo.create', compact('seo', 'user'));
    }

    public function store(SeoStore $request)
    {
        $data = $request->validated();

        $route = $data['route'];
        $title = $data['title'];
        $description = $data['description'];

        $this->seoService->store($route, $title, $description);

        return redirect()->route('admin.seo')->with('status', __('Seo entry successfully added'));
    }

    public function show(Request $request, $id)
    {
        list($seo, $user, $result) = $this->handler($request, $id);

        return view('seo.show', compact('seo', 'result', 'user'));
    }

    public function edit(Request $request, $id)
    {
        list($seo, $user, $result) = $this->handler($request, $id);

        return view('seo.edit', compact('seo', 'user', 'result'));
    }

    public function update(SeoUpdate $request, int $id)
    {
        $data = $request->validated();

        $title = $data['title'];
        $description = $data['description'];

        if ($this->seoService->update($id, $title, $description)) {
            return redirect()->route('seo.show', ['id' => $id]);
        } else {
            return back()->withInput();
        }
    }

    public function destroy(int $id)
    {
        $this->seoService->delete($id);

        return redirect()->route('admin.seo');
    }

    /**
     * Подготавливает строки SEO-справочника для таблицы админки.
     *
     * @param array<int, array<string, mixed>> $allSeo
     * @return list<array<string, mixed>>
     */
    private function buildSeoRows(array $allSeo): array
    {
        $knownRoutes = [
            'page.home' => ['Главная', '/'],
            'page.paginate' => ['Главная', '/'],
            'posts.index' => ['Публикации', '/posts'],
            'posts.paginate' => ['Публикации', '/posts'],
            'posts.rated' => ['Лучшее', '/best/rated'],
            'best.rated.paginate' => ['Лучшее', '/best/rated'],
            'category.show' => ['Категории', '/category/{category}'],
            'category.paginate' => ['Категории', '/category'],
            'page.about' => ['О сайте', '/about'],
            'page.rules' => ['Правила', '/rules'],
            'search.index' => ['Поиск', '/search'],
            'users' => ['Пользователи', '/users'],
            'admin.seo' => ['SEO', '/admin/seo'],
            'admin.settings' => ['Настройки', '/admin/settings'],
            'admin.settings.publications' => ['Настройки: публикации', '/admin/settings/publications'],
            'admin.settings.moderation' => ['Настройки: модерация', '/admin/settings/moderation'],
            'admin.settings.notifications' => ['Настройки: уведомления', '/admin/settings/notifications'],
            'admin.settings.security' => ['Настройки: безопасность', '/admin/settings/security'],
            'admin.settings.integrations' => ['Настройки: интеграции', '/admin/settings/integrations'],
            'logs.index' => ['Бортжурналы', '/logs'],
            'journals.index' => ['Бортжурналы', '/logs'],
            'routes.index' => ['Маршруты', '/routes'],
            'articles.index' => ['Статьи', '/articles'],
        ];

        $thumbRoutes = [
            'page.home' => 'images/admin/seo-1.jpg',
            'logs.index' => 'images/admin/seo-2.jpg',
            'journals.index' => 'images/admin/seo-2.jpg',
            'routes.index' => 'images/admin/seo-3.jpg',
            'posts.index' => 'images/admin/seo-4.jpg',
            'articles.index' => 'images/admin/seo-5.jpg',
        ];

        $titleCounts = [];
        foreach ($allSeo as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $titleCounts[$title] = ($titleCounts[$title] ?? 0) + 1;
        }

        $rows = [];
        foreach (array_values($allSeo) as $index => $item) {
            $routeName = (string) ($item['route_name'] ?? '');
            $title = trim((string) ($item['title'] ?? ''));
            $description = trim((string) ($item['description'] ?? ''));
            $hasDescription = $description !== '';
            $isDuplicateTitle = $title !== '' && ($titleCounts[$title] ?? 0) > 1;

            if ($title === '') {
                $metaStatus = 'no_title';
            } elseif (!$hasDescription) {
                $metaStatus = 'no_description';
            } elseif ($isDuplicateTitle) {
                $metaStatus = 'duplicate';
            } else {
                $metaStatus = 'filled';
            }

            [$name, $path] = $knownRoutes[$routeName] ?? [$routeName !== '' ? $routeName : 'Без названия', null];
            if ($path === null && $routeName !== '') {
                try {
                    $path = parse_url(route($routeName), PHP_URL_PATH) ?: '/';
                } catch (\Throwable) {
                    $path = null;
                }
            }

            $isNoIndex = $routeName !== ''
                && (str_contains($routeName, 'search') || str_starts_with($routeName, 'admin.'));

            $thumb = null;
            if (!$isNoIndex) {
                $thumb = $thumbRoutes[$routeName] ?? ($index < 6 ? 'images/admin/seo-'.($index + 1).'.jpg' : null);
            }

            $rows[] = [
                'id' => (int) ($item['id'] ?? 0),
                'route_name' => $routeName,
                'name' => $name,
                'path' => $path,
                'title' => $title,
                'description' => $description,
                'has_description' => $hasDescription,
                'is_duplicate_title' => $isDuplicateTitle,
                'indexation_allowed' => !$isNoIndex,
                'meta_status' => $metaStatus,
                'thumb' => $thumb,
            ];
        }

        return $rows;
    }

    /**
     * @param Request $request
     * @param $id
     * @return array
     */
    private function handler(Request $request, $id): array
    {
        $result = $this->seoService->getSeoById($id);
        $seo = $this->pageSeo($request, (string) $id);

        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        return array($seo, $user, $result);
    }

    private function pageSeo(Request $request, ?string $suffix = null): array
    {
        try {
            return $this->seoService->getSeoData($request, $suffix);
        } catch (ModelNotFoundException) {
            $title = $suffix === null ? 'SEO' : 'SEO '.$suffix;

            return ['title' => $title, 'description' => $title];
        }
    }

}