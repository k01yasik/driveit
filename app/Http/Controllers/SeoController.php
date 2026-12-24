<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeoStore;
use App\Post;
use App\Redirect;
use App\RobotsHistory;
use App\SeoTemplate;
use App\Services\SettingsService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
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
    protected SettingsService $settings;

    public function __construct(SeoService $seoService, UserService $userService, SettingsService $settings)
    {
        $this->seoService = $seoService;
        $this->userService = $userService;
        $this->settings = $settings;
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

    public function templates(Request $request)
    {
        $rows = SeoTemplate::query()->get()->keyBy('type');
        $types = SeoTemplate::types();
        $templates = [];

        foreach ($types as $type => $meta) {
            $defaults = SeoTemplate::defaultTemplates($type);
            $row = $rows->get($type);
            $title = $row?->title_template ?? $defaults['title'];
            $description = $row?->description_template ?? $defaults['description'];
            $templates[$type] = [
                'label' => $meta['label'],
                'placeholders' => $meta['placeholders'],
                'title_template' => $title,
                'description_template' => $description,
                'preview' => $this->seoService->renderTemplate($type, $meta['sample']),
            ];
        }

        $seo = $this->pageSeo($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());

        return view('admin.seo.templates', compact('seo', 'user', 'templates'));
    }

    public function updateTemplates(Request $request)
    {
        $data = $request->validate([
            'title_template' => ['required', 'array'],
            'title_template.*' => ['required', 'string', 'max:255'],
            'description_template' => ['nullable', 'array'],
            'description_template.*' => ['nullable', 'string', 'max:500'],
        ]);

        $types = SeoTemplate::types();
        $errors = [];

        foreach ($types as $type => $meta) {
            foreach (['title_template', 'description_template'] as $field) {
                $text = (string) ($data[$field][$type] ?? '');
                preg_match_all('/\{([a-z_]+)\}/u', $text, $matches);
                foreach ($matches[1] as $placeholder) {
                    if (! in_array($placeholder, $meta['placeholders'], true)) {
                        $errors[$field . '.' . $type] = 'Неизвестная переменная {' . $placeholder . '} в шаблоне «' . $meta['label'] . '».';
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($types as $type => $meta) {
            SeoTemplate::query()->updateOrCreate(['type' => $type], [
                'title_template' => $data['title_template'][$type],
                'description_template' => $data['description_template'][$type] ?? '',
            ]);
        }

        return redirect()->route('admin.seo.templates')->with('admin_status', 'SEO-шаблоны сохранены.');
    }

    public function redirects(Request $request)
    {
        $redirects = Redirect::query()->orderByDesc('id')->paginate(10);
        $seo = $this->pageSeo($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $total = Redirect::query()->count();

        return view('admin.seo.redirects', compact('seo', 'user', 'redirects', 'total'));
    }

    public function storeRedirect(Request $request)
    {
        $from = $this->normalizePath((string) $request->input('from_path', ''));
        $to = $this->normalizeTarget((string) $request->input('to_path', ''));

        $validator = Validator::make([
            'from_path' => $from,
            'to_path' => $to,
            'status_code' => $request->input('status_code', 301),
            'is_active' => $request->boolean('is_active', true),
        ], [
            'from_path' => ['required', 'string', 'max:255', 'unique:redirects,from_path'],
            'to_path' => ['required', 'string', 'max:255'],
            'status_code' => ['required', 'integer', 'in:301,302'],
            'is_active' => ['boolean'],
        ]);

        $validator->after(function ($check) use ($from, $to): void {
            if ($from !== '' && $from === $to) {
                $check->errors()->add('to_path', 'Целевой адрес совпадает с исходным.');
            } elseif ($from !== '' && $to !== '' && $this->redirectCreatesLoop($from, $to)) {
                $check->errors()->add('to_path', 'Обнаружен цикл перенаправлений.');
            }
        });

        $data = $validator->validate();

        Redirect::create([
            'from_path' => $data['from_path'],
            'to_path' => $data['to_path'],
            'status_code' => (int) $data['status_code'],
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()->route('admin.seo.redirects')->with('admin_status', 'Редирект добавлен.');
    }

    public function toggleRedirect(int $id)
    {
        $redirect = Redirect::query()->findOrFail($id);
        $redirect->is_active = ! $redirect->is_active;
        $redirect->save();

        return back()->with('admin_status', $redirect->is_active ? 'Редирект включён.' : 'Редирект выключен.');
    }

    public function updateRedirect(Request $request, int $id): \Illuminate\Http\RedirectResponse
    {
        $redirect = Redirect::query()->findOrFail($id);
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('redirects', 'from_path')->ignore($redirect->id)],
            'to_path' => ['required', 'string', 'max:255'],
            'status_code' => ['required', 'integer', \Illuminate\Validation\Rule::in([301, 302])],
        ]);

        $from = $this->normalizePath((string) $data['from_path']);
        $to = $this->normalizeTarget((string) $data['to_path']);
        if ($from === $to) {
            return back()->withErrors(['to_path' => 'Адрес назначения совпадает с исходным.']);
        }
        if ($this->redirectCreatesLoop($from, $to, $redirect->id)) {
            return back()->withErrors(['to_path' => 'Обнаружен цикл перенаправлений.'])->withInput();
        }

        $redirect->update([
            'from_path' => $from,
            'to_path' => $to,
            'status_code' => (int) $data['status_code'],
        ]);

        return redirect()->route('admin.seo.redirects')->with('admin_status', 'Редирект обновлён.');
    }

    public function destroyRedirect(int $id)
    {
        Redirect::query()->findOrFail($id)->delete();

        return redirect()->route('admin.seo.redirects')->with('admin_status', 'Редирект удалён.');
    }

    public function checkSitemap()
    {
        try {
            $xml = app(\App\Http\Controllers\SitemapController::class)->index()->getContent();
            $dom = new \DOMDocument();
            if (! @$dom->loadXML($xml)) {
                return back()->withErrors(['sitemap' => 'XML карты сайта некорректен.']);
            }
            $locs = $dom->getElementsByTagName('loc');
            $count = 0;
            $broken = [];
            foreach ($locs as $loc) {
                $value = trim($loc->textContent);
                $parts = parse_url($value);
                if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host']) || empty($parts['path'])) {
                    $broken[] = $value;
                }
                $count++;
            }
            if ($broken !== []) {
                return back()->withErrors(['sitemap' => 'Некорректные URL в карте: ' . implode(', ', array_slice($broken, 0, 3))]);
            }

            return back()->with('admin_status', 'Sitemap проверен: ' . $count . ' URL, XML корректен.');
        } catch (\Throwable $exception) {
            return back()->withErrors(['sitemap' => 'Не удалось проверить карту сайта: ' . $exception->getMessage()]);
        }
    }

    public function templatesPreview(Request $request): \Illuminate\View\View
    {
        $types = SeoTemplate::types();
        $samples = [];
        foreach ($types as $type => $meta) {
            $samples[$type] = [
                'label' => $meta['label'],
                'sample' => $meta['sample'],
                'preview' => $this->seoService->renderTemplate($type, $meta['sample']),
            ];
        }

        return view('admin.seo.templates-preview', [
            'samples' => $samples,
            'seo' => $this->pageSeo($request),
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
        ]);
    }

    public function sitemap(Request $request)
    {
        $seo = $this->pageSeo($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $counts = $this->sitemapCounts();
        $sitemapUrl = route('sitemap');
        $lastModified = Post::query()->published()->max('updated_at');

        return view('admin.seo.sitemap', [
            'seo' => $seo, 'user' => $user, 'counts' => $counts, 'sitemapUrl' => $sitemapUrl,
            'lastModified' => $lastModified, 'values' => $this->settings->all(),
        ]);
    }

    public function updateSitemap(Request $request)
    {
        $this->settings->setMany([
            'seo.sitemap_posts' => $request->boolean('seo_sitemap_posts'),
            'seo.sitemap_categories' => $request->boolean('seo_sitemap_categories'),
            'seo.sitemap_static' => $request->boolean('seo_sitemap_static'),
        ]);

        return back()->with('admin_status', 'Настройки карты сайта сохранены.');
    }

    public function robots(Request $request)
    {
        $seo = $this->pageSeo($request);
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $path = public_path('robots.txt');
        $content = File::exists($path)
            ? (string) File::get($path)
            : (string) $this->settings->get('seo.robots_txt', "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /user/");
        $history = RobotsHistory::query()->with('user.profile')->orderByDesc('id')->limit(10)->get();

        return view('admin.seo.robots', compact('seo', 'user', 'content', 'history'));
    }

    public function updateRobots(Request $request)
    {
        $data = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
        ]);

        $this->validateRobots($data['content']);

        if (@file_put_contents(public_path('robots.txt'), $data['content']) === false) {
            throw ValidationException::withMessages(['content' => 'Не удалось записать файл public/robots.txt.']);
        }

        $this->settings->setMany(['seo.robots_txt' => $data['content']]);
        RobotsHistory::create(['user_id' => Auth::id(), 'content' => $data['content']]);

        return back()->with('admin_status', 'robots.txt сохранён.');
    }

    public function restoreRobots(int $id)
    {
        $entry = RobotsHistory::query()->findOrFail($id);

        if (@file_put_contents(public_path('robots.txt'), $entry->content) === false) {
            throw ValidationException::withMessages(['content' => 'Не удалось записать файл public/robots.txt.']);
        }

        $this->settings->setMany(['seo.robots_txt' => $entry->content]);
        RobotsHistory::create(['user_id' => Auth::id(), 'content' => $entry->content]);

        return back()->with('admin_status', 'robots.txt восстановлен из истории.');
    }

    public function check(Request $request)
    {
        $rows = $this->seoService->getAllData();
        $issues = [];
        $checked = count($rows);
        $titles = [];

        foreach ($rows as $row) {
            $routeName = (string) ($row['route_name'] ?? '');
            $title = trim((string) ($row['title'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));

            if ($title === '') {
                $issues[] = 'Нет Title: ' . $routeName;
            } else {
                $titles[$title][] = $routeName;
            }
            if ($description === '') {
                $issues[] = 'Нет описания: ' . $routeName;
            }
            if ($routeName !== '' && ! Route::has($routeName)) {
                $issues[] = 'Нет маршрута: ' . $routeName;
            }
        }

        foreach ($titles as $title => $routes) {
            if (count($routes) > 1) {
                $issues[] = 'Дублируется Title «' . $title . '»: ' . implode(', ', $routes);
            }
        }

        $posts = Post::query()->published()->get(['id', 'name', 'title', 'description']);
        $checked += $posts->count();
        foreach ($posts as $post) {
            if (trim((string) $post->title) === '' || trim((string) $post->description) === '') {
                $issues[] = 'Публикация без метаданных: ' . ($post->name ?: $post->title ?: ('#' . $post->id));
            }
        }

        $result = [
            'checked' => $checked,
            'errors' => count($issues),
            'items' => array_slice($issues, 0, 50),
            'checked_at' => now()->format('d.m.Y H:i'),
        ];

        return redirect()->route('admin.seo')
            ->with('seo_check', $result)
            ->with('admin_status', 'Проверка завершена: проверено ' . $checked . ', ошибок — ' . count($issues) . '.');
    }

    /**
     * @return array{posts:int,post_pages:int,categories:int,static:int,total:int}
     */
    private function sitemapCounts(): array
    {
        $posts = Post::query()->published()->count();
        $perPage = max(1, (int) config('pagination.postsPerPage', 10));
        $postPages = max(0, (int) ceil($posts / $perPage) - 1);

        $includePosts = (bool) $this->settings->get('seo.sitemap_posts', true);
        $includeCategories = (bool) $this->settings->get('seo.sitemap_categories', true);
        $includeStatic = (bool) $this->settings->get('seo.sitemap_static', true);

        $categories = 12;
        $static = 9;

        return [
            'posts' => $includePosts ? $posts : 0,
            'post_pages' => $includePosts ? $postPages : 0,
            'categories' => $includeCategories ? $categories : 0,
            'static' => $includeStatic ? $static : 0,
            'total' => ($includePosts ? $posts + $postPages : 0)
                + ($includeCategories ? $categories : 0)
                + ($includeStatic ? $static : 0),
        ];
    }

    private function validateRobots(string $content): void
    {
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];

        foreach ($lines as $index => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (! preg_match('/^(User-agent|Disallow|Allow|Sitemap|Crawl-delay|Host|Clean-param)\s*:/i', $line)) {
                throw ValidationException::withMessages([
                    'content' => 'Некорректная строка ' . ($index + 1) . ': ' . mb_substr($line, 0, 60),
                ]);
            }
        }
    }

    private function normalizePath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        $path = '/' . ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path;
    }

    private function normalizeTarget(string $target): string
    {
        $target = trim($target);
        if ($target === '') {
            return '';
        }
        if (preg_match('~^https?://~i', $target) === 1) {
            return $target;
        }

        return $this->normalizePath($target);
    }

    private function redirectCreatesLoop(string $from, string $to, ?int $ignoreId = null): bool
    {
        $current = $to;
        $visited = [];

        for ($i = 0; $i < 10; $i++) {
            if ($current === $from) {
                return true;
            }
            if (isset($visited[$current])) {
                return true;
            }
            $visited[$current] = true;

            if (preg_match('~^https?://~i', $current) === 1) {
                return false;
            }

            $nextQuery = Redirect::query()->where('from_path', $current)->where('is_active', true);
            if ($ignoreId !== null) {
                $nextQuery->where('id', '!=', $ignoreId);
            }
            $next = $nextQuery->value('to_path');
            if ($next === null) {
                return false;
            }
            $current = (string) $next;
        }

        return true;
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
            \App\Seo::query()->whereKey($id)->update([
                'is_indexable' => $request->boolean('is_indexable'),
                'is_followable' => $request->boolean('is_followable'),
            ]);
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
            'logs.index' => ['Бортжурналы', '/category/journal'],
            'journals.index' => ['Бортжурналы', '/category/journal'],
            'routes.index' => ['Маршруты', '/category/routes'],
            'articles.index' => ['Статьи', '/category/articles'],
        ];

        $thumbRoutes = [];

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

            $isNoIndex = ! ((bool) ($item['is_indexable'] ?? true))
                || ! ((bool) ($item['is_followable'] ?? true))
                || ($routeName !== ''
                && (str_contains($routeName, 'search') || str_starts_with($routeName, 'admin.')));

            $thumb = null;
            if (!$isNoIndex) {
                $thumb = $thumbRoutes[$routeName] ?? null;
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