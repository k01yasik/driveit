<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Car;
use App\Http\Controllers\Controller;
use App\Support\AdminQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class JournalsController extends Controller
{
    private const PER_PAGE = 8;

    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    private const PLACEHOLDER_IMAGE = '/images/admin/journal-placeholder.svg';

    private const SORTS = ['last_desc', 'last_asc', 'mileage_desc', 'mileage_asc', 'entries_desc', 'entries_asc'];

    public function index(Request $request): View
    {
        $page = max(1, (int) $request->query('page', 1));
        $filters = AdminQuery::only($request, ['q', 'make', 'model', 'year', 'sort']);
        $q = $filters['q'] ?? '';
        $make = $filters['make'] ?? '';
        $model = $filters['model'] ?? '';
        $year = max(0, (int) ($filters['year'] ?? 0));
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? $filters['sort'] : '';

        $base = Car::query();
        if ($q !== '') {
            $base->where(function (Builder $where) use ($q): void {
                $where->where('make', 'like', '%' . $q . '%')
                    ->orWhere('model', 'like', '%' . $q . '%')
                    ->orWhereHas('user', function (Builder $users) use ($q): void {
                        $users->where('username', 'like', '%' . $q . '%')
                            ->orWhereHas('profile', function (Builder $profile) use ($q): void {
                                $profile->where('first_name', 'like', '%' . $q . '%')
                                    ->orWhere('last_name', 'like', '%' . $q . '%');
                            });
                    });
            });
        }
        if ($make !== '') {
            $base->where('make', $make);
        }
        if ($model !== '') {
            $base->where('model', $model);
        }
        if ($year > 0) {
            $base->where('year', $year);
        }

        $query = (clone $base)
            ->with([
                'user.profile',
                'album',
                'posts' => fn ($posts) => $posts->orderByDesc('date_published')->orderByDesc('id')->limit(1),
            ])
            ->withCount('posts as entries_count');

        if (str_starts_with($sort, 'last_')) {
            $query->withMax('posts as last_published_at', 'date_published');
        }

        match ($sort) {
            'last_desc' => $query->orderByDesc('last_published_at')->orderByDesc('id'),
            'last_asc' => $query->orderBy('last_published_at')->orderBy('id'),
            'mileage_desc' => $query->orderByDesc('odometer_km')->orderByDesc('id'),
            'mileage_asc' => $query->orderBy('odometer_km')->orderBy('id'),
            'entries_desc' => $query->orderByDesc('entries_count')->orderByDesc('id'),
            'entries_asc' => $query->orderBy('entries_count')->orderBy('id'),
            default => $query->orderByDesc('id'),
        };

        $journals = $query->paginate(self::PER_PAGE, page: $page);
        if ($journals->total() > 0 && $journals->currentPage() > $journals->lastPage()) {
            abort(404);
        }

        $journals->setCollection(
            $journals->getCollection()->map(fn (Car $car): array => $this->present($car))
        );

        $tabs = [
            ['label' => 'Все', 'count' => (clone $base)->count(), 'href' => route('admin.journals'), 'active' => true],
            ['label' => 'Активные', 'count' => (clone $base)->whereHas('posts')->count(), 'disabled' => true],
            ['label' => 'На проверке', 'count' => 0, 'disabled' => true],
            ['label' => 'Скрытые', 'count' => 0, 'disabled' => true],
            ['label' => 'В архиве', 'count' => 0, 'disabled' => true],
        ];

        $params = array_filter([
            'q' => $q,
            'make' => $make,
            'model' => $model,
            'year' => $year > 0 ? $year : '',
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        $pageUrlPattern = AdminQuery::pagePattern(route('admin.journals'), $params);
        $firstPageUrl = AdminQuery::url(route('admin.journals'), $params);
        $sortUrls = [
            'last' => AdminQuery::sortUrl(route('admin.journals'), $params, $sort === 'last_desc' ? 'last_asc' : 'last_desc'),
            'mileage' => AdminQuery::sortUrl(route('admin.journals'), $params, $sort === 'mileage_desc' ? 'mileage_asc' : 'mileage_desc'),
            'entries' => AdminQuery::sortUrl(route('admin.journals'), $params, $sort === 'entries_desc' ? 'entries_asc' : 'entries_desc'),
        ];
        $makeOptions = Car::query()->whereNotNull('make')->where('make', '!=', '')->distinct()->orderBy('make')->pluck('make')->all();
        $modelOptions = Car::query()->whereNotNull('model')->where('model', '!=', '')->distinct()->orderBy('model')->pluck('model')->all();
        $yearOptions = Car::query()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year')->all();
        $hasFilters = $q !== '' || $make !== '' || $model !== '' || $year > 0;
        $resetUrl = route('admin.journals');

        return view('admin.journals.index', compact(
            'journals',
            'tabs',
            'q',
            'make',
            'model',
            'year',
            'sort',
            'makeOptions',
            'modelOptions',
            'yearOptions',
            'pageUrlPattern',
            'firstPageUrl',
            'sortUrls',
            'hasFilters',
            'resetUrl',
        ));
    }

    /**
     * @return array{name:string,meta:string,owner:string,avatar:?string,mileage:string,entries:int,last_title:string,last_date:string,status:string,tone:string,image:string}
     */
    private function present(Car $car): array
    {
        $profile = $car->user?->profile;
        $owner = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
        if ($owner === '') {
            $owner = $car->user?->username ?? '—';
        }

        $metaParts = [];
        if ($car->year !== null) {
            $metaParts[] = (string) $car->year;
        }
        if ($car->engine_volume !== null) {
            $metaParts[] = number_format((float) $car->engine_volume, 1, '.', '') . ' л';
        }

        $entries = (int) ($car->entries_count ?? 0);
        $lastPost = $car->posts->first();
        $lastDate = $lastPost?->getRawOriginal('date_published') ?? $lastPost?->getRawOriginal('created_at');

        $cover = $car->album?->cover;

        return [
            'name' => trim($car->make . ' ' . $car->model),
            'meta' => $metaParts !== [] ? implode(' · ', $metaParts) : '—',
            'owner' => $owner,
            'avatar' => $profile?->avatar ? asset($profile->avatar) : null,
            'mileage' => $car->odometer_km !== null
                ? number_format((int) $car->odometer_km, 0, ',', ' ') . ' км'
                : '—',
            'entries' => $entries,
            'last_title' => $lastPost ? (string) ($lastPost->name ?: $lastPost->title) : '—',
            'last_date' => $lastDate ? $this->formatDate(Carbon::parse($lastDate)) : '—',
            'status' => $entries > 0 ? 'Активен' : 'Без записей',
            'tone' => $entries > 0 ? 'success' : 'neutral',
            'image' => $cover ? asset($cover) : asset(self::PLACEHOLDER_IMAGE),
        ];
    }

    private function formatDate(Carbon $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month] ?? '', $date->year);
    }
}
