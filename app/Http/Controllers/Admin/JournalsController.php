<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Car;
use App\Http\Controllers\Controller;
use App\Post;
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

    public function index(Request $request): View
    {
        $page = max(1, (int) $request->query('page', 1));

        $journals = Car::query()
            ->with([
                'user.profile',
                'album',
                'posts' => fn ($query) => $query->orderByDesc('date_published')->orderByDesc('id')->limit(1),
            ])
            ->withCount('posts as entries_count')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, page: $page);

        if ($journals->total() > 0 && $journals->currentPage() > $journals->lastPage()) {
            abort(404);
        }

        $journals->setCollection(
            $journals->getCollection()->map(fn (Car $car): array => $this->present($car))
        );

        $activeCars = Car::query()->whereHas('posts')->count();

        $tabs = [
            ['label' => 'Все', 'count' => $journals->total(), 'href' => route('admin.journals'), 'active' => true],
            ['label' => 'Активные', 'count' => $activeCars, 'disabled' => true],
            ['label' => 'На проверке', 'count' => 0, 'disabled' => true],
            ['label' => 'Скрытые', 'count' => 0, 'disabled' => true],
            ['label' => 'В архиве', 'count' => 0, 'disabled' => true],
        ];

        return view('admin.journals.index', compact('journals', 'tabs'));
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
