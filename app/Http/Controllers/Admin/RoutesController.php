<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Post;
use App\Support\AdminQuery;
use App\Support\PostStatus;
use App\Support\PostType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RoutesController extends Controller
{
    private const PER_PAGE = 8;

    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    private const SORTS = ['updated_desc', 'updated_asc'];

    public function index(Request $request): View
    {
        $status = PostStatus::normalize($request->query('status'));
        $page = max(1, (int) $request->query('page', 1));
        $filters = AdminQuery::only($request, ['q', 'sort']);
        $q = $filters['q'] ?? '';
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : 'updated_desc';
        $categoryIds = PostType::categoryIds('routes');

        $base = Post::query()->whereHas('categories', fn (Builder $query) => $query->whereIn('categories.id', $categoryIds));
        if ($q !== '') {
            $base->where(function (Builder $where) use ($q): void {
                $where->where('name', 'like', '%' . $q . '%')->orWhere('title', 'like', '%' . $q . '%');
            });
        }

        $query = (clone $base)->with(['user.profile']);
        PostStatus::apply($query, $status);
        $query->orderBy('updated_at', $sort === 'updated_asc' ? 'asc' : 'desc')->orderBy('id', $sort === 'updated_asc' ? 'asc' : 'desc');

        $routes = $query->paginate(self::PER_PAGE, page: $page);
        if ($routes->total() > 0 && $routes->currentPage() > $routes->lastPage()) {
            abort(404);
        }

        $routes->setCollection($routes->getCollection()->map(fn (Post $post): array => $this->present($post)));

        $counts = PostStatus::counts($base);
        $draftCount = $counts['draft'] + $counts['scheduled'];

        $tabs = [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.routes'), 'active' => $status === ''],
            ['label' => 'Опубликовано', 'count' => $counts['published'], 'href' => route('admin.routes', ['status' => 'published']), 'active' => $status === 'published'],
            ['label' => 'На проверке', 'count' => 0, 'disabled' => true],
            ['label' => 'Черновики', 'count' => $draftCount, 'href' => route('admin.routes', ['status' => 'draft']), 'active' => $status === 'draft'],
            ['label' => 'В архиве', 'count' => $counts['archive'], 'href' => route('admin.routes', ['status' => 'archive']), 'active' => $status === 'archive'],
        ];

        $params = array_filter([
            'q' => $q,
            'status' => $status,
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        $pageUrlPattern = AdminQuery::pagePattern(route('admin.routes'), $params);
        $firstPageUrl = AdminQuery::url(route('admin.routes'), $params);
        $sortUrls = [
            'updated' => AdminQuery::sortUrl(route('admin.routes'), $params, $sort === 'updated_asc' ? 'updated_desc' : 'updated_asc'),
        ];
        $hasFilters = $q !== '';
        $resetUrl = route('admin.routes', $status !== '' ? ['status' => $status] : []);

        return view('admin.routes.index', compact(
            'routes',
            'tabs',
            'status',
            'q',
            'sort',
            'pageUrlPattern',
            'firstPageUrl',
            'sortUrls',
            'hasFilters',
            'resetUrl',
        ));
    }

    /**
     * Характеристик маршрута (точки, длина, время) в базе пока нет — до этапа
     * с post_routes честно показываем прочерк, а не демо-значения.
     *
     * @return array{name:string,cities:string,author:string,avatar:?string,length:string,duration:string,updated:string,status:string,tone:string,image:string}
     */
    private function present(Post $post): array
    {
        $profile = $post->user?->profile;
        $author = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
        if ($author === '') {
            $author = $post->user?->username ?? '—';
        }

        $statusKey = PostStatus::key($post);
        [$statusLabel, $statusTone] = PostStatus::meta($statusKey);

        return [
            'name' => (string) ($post->name ?: $post->title),
            'cities' => '—',
            'author' => $author,
            'avatar' => $profile?->avatar ? asset($profile->avatar) : null,
            'length' => '—',
            'duration' => '—',
            'updated' => $this->formatDate(Carbon::parse($post->getRawOriginal('updated_at') ?? $post->updated_at ?? now())),
            'status' => $statusLabel,
            'tone' => $statusTone,
            'image' => $post->image_path ? asset($post->image_path) : asset(Post::PLACEHOLDER_IMAGE),
        ];
    }

    private function formatDate(Carbon $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month] ?? '', $date->year);
    }
}
