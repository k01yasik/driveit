<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Category;
use App\Http\Controllers\Controller;
use App\Post;
use App\Support\PostStatus;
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

    public function index(Request $request): View
    {
        $status = PostStatus::normalize($request->query('status'));
        $page = max(1, (int) $request->query('page', 1));
        $categoryIds = $this->routesCategoryIds();

        $base = Post::query()->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $categoryIds));
        $query = (clone $base)->with(['user.profile']);
        PostStatus::apply($query, $status);

        $routes = $query->orderByDesc('id')->paginate(self::PER_PAGE, page: $page);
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

        return view('admin.routes.index', compact('routes', 'tabs'));
    }

    /**
     * @return list<int>
     */
    private function routesCategoryIds(): array
    {
        $root = Category::query()->where('name', 'routes')->first();
        if ($root === null) {
            return [];
        }

        $ids = [$root->id];
        $frontier = [$root->id];
        $guard = 0;

        while ($frontier !== [] && $guard++ < 10) {
            $children = Category::query()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $children = array_values(array_diff($children, $ids));
            if ($children === []) {
                break;
            }
            $ids = array_merge($ids, $children);
            $frontier = $children;
        }

        return array_map('intval', $ids);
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
