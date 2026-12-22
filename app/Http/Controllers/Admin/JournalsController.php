<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Car;
use App\Http\Controllers\Controller;
use App\Post;
use App\Services\ModerationLogService;
use App\Support\AdminQuery;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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

    public function __construct(private readonly ModerationLogService $logs)
    {
    }

    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Car::JOURNAL_STATUSES)
            ? (string) $request->query('status')
            : '';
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

        $counts = ['all' => (clone $base)->count()];
        foreach (array_keys(Car::JOURNAL_STATUSES) as $statusKey) {
            $counts[$statusKey] = (clone $base)->where('journal_status', $statusKey)->count();
        }

        if ($status !== '') {
            $base->where('journal_status', $status);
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
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.journals'), 'active' => $status === ''],
            ['label' => 'Активные', 'count' => $counts[Car::JOURNAL_ACTIVE], 'href' => route('admin.journals', ['status' => Car::JOURNAL_ACTIVE]), 'active' => $status === Car::JOURNAL_ACTIVE],
            ['label' => 'На проверке', 'count' => $counts[Car::JOURNAL_PENDING], 'href' => route('admin.journals', ['status' => Car::JOURNAL_PENDING]), 'active' => $status === Car::JOURNAL_PENDING],
            ['label' => 'Скрытые', 'count' => $counts[Car::JOURNAL_HIDDEN], 'href' => route('admin.journals', ['status' => Car::JOURNAL_HIDDEN]), 'active' => $status === Car::JOURNAL_HIDDEN],
            ['label' => 'В архиве', 'count' => $counts[Car::JOURNAL_ARCHIVED], 'href' => route('admin.journals', ['status' => Car::JOURNAL_ARCHIVED]), 'active' => $status === Car::JOURNAL_ARCHIVED],
        ];

        $params = array_filter([
            'status' => $status,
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
        $resetUrl = route('admin.journals', $status !== '' ? ['status' => $status] : []);

        return view('admin.journals.index', compact(
            'journals',
            'tabs',
            'status',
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

    public function show(int $car): View
    {
        $model = Car::query()->with(['user.profile', 'album', 'moderator.profile'])->findOrFail($car);
        $entries = Post::query()
            ->where('car_id', $model->id)
            ->with('user.profile')
            ->orderByDesc('date_published')
            ->orderByDesc('id')
            ->paginate(10);

        return view('admin.journals.show', [
            'car' => $model,
            'row' => $this->present($model->loadCount('posts as entries_count')),
            'entries' => $entries,
            'statusOptions' => Car::JOURNAL_STATUSES,
            'statusKey' => $model->journal_status,
        ]);
    }

    public function create(): View
    {
        return view('admin.journals.create', [
            'car' => new Car(['journal_status' => Car::JOURNAL_ACTIVE]),
            'owners' => $this->owners(),
            'statusOptions' => Car::JOURNAL_STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateJournal($request);

        $car = Car::create([
            'user_id' => (int) $data['owner_id'],
            'make' => $data['make'],
            'model' => $data['model'],
            'year' => $data['year'] ?? null,
            'odometer_km' => $data['odometer_km'] ?? null,
            'journal_status' => Car::JOURNAL_ACTIVE,
        ]);

        /** @var User $admin */
        $admin = Auth::user();
        $this->logs->log('journal.created', $car, $admin);

        return redirect()->route('admin.journals.show', ['car' => $car->id])
            ->with('admin_status', 'Бортжурнал создан.');
    }

    public function edit(int $car): View
    {
        $model = Car::query()->findOrFail($car);

        return view('admin.journals.edit', [
            'car' => $model,
            'owners' => $this->owners(),
            'statusOptions' => Car::JOURNAL_STATUSES,
        ]);
    }

    public function update(Request $request, int $car): RedirectResponse
    {
        $model = Car::query()->findOrFail($car);
        $data = $this->validateJournal($request);

        $model->fill([
            'user_id' => (int) $data['owner_id'],
            'make' => $data['make'],
            'model' => $data['model'],
            'year' => $data['year'] ?? null,
            'odometer_km' => $data['odometer_km'] ?? null,
        ])->save();

        /** @var User $admin */
        $admin = Auth::user();
        $this->logs->log('journal.updated', $model, $admin);

        return redirect()->route('admin.journals.show', ['car' => $model->id])
            ->with('admin_status', 'Бортжурнал обновлён.');
    }

    public function status(Request $request, int $car): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Car::JOURNAL_STATUSES))],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $model = Car::query()->findOrFail($car);
        $this->applyStatus($model, $data['status'], $data['reason'] ?? null);

        return back()->with('admin_status', 'Статус бортжурнала обновлён.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', Rule::in(array_keys(Car::JOURNAL_STATUSES))],
        ]);

        $updated = 0;
        foreach (Car::query()->whereIn('id', $data['ids'])->get() as $model) {
            $this->applyStatus($model, $data['action'], null);
            $updated++;
        }

        return back()->with('admin_status', 'Обновлено бортжурналов: ' . $updated);
    }

    private function applyStatus(Car $car, string $status, ?string $reason): void
    {
        $reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;

        $car->forceFill([
            'journal_status' => $status,
            'journal_moderated_by' => Auth::id(),
            'journal_moderated_at' => now(),
            'journal_reason' => $reason,
        ])->save();

        /** @var User|null $admin */
        $admin = Auth::user();
        $this->logs->log('journal.' . $status, $car, $admin, array_filter(['reason' => $reason]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateJournal(Request $request): array
    {
        return $request->validate([
            'owner_id' => ['required', 'integer', 'exists:users,id'],
            'make' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'odometer_km' => ['nullable', 'integer', 'min:0', 'max:2000000'],
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function owners(): array
    {
        return User::query()
            ->with('profile')
            ->orderBy('username')
            ->limit(500)
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                $user->id => trim(((string) ($user->profile?->first_name ?? '')) . ' ' . ((string) ($user->profile?->last_name ?? ''))) ?: $user->username,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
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

        $statusKey = $car->journal_status ?: Car::JOURNAL_ACTIVE;
        [$statusLabel, $statusTone] = Car::journalMeta($statusKey);
        if ($statusKey === Car::JOURNAL_ACTIVE && $entries === 0) {
            $statusLabel = 'Без записей';
            $statusTone = 'neutral';
        }

        return [
            'id' => $car->id,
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
            'status' => $statusLabel,
            'tone' => $statusTone,
            'status_key' => $statusKey,
            'reason' => $car->journal_reason,
            'image' => $cover ? asset($cover) : asset(self::PLACEHOLDER_IMAGE),
        ];
    }

    private function formatDate(Carbon $date): string
    {
        return sprintf('%d %s %d', $date->day, self::MONTHS[$date->month] ?? '', $date->year);
    }
}
