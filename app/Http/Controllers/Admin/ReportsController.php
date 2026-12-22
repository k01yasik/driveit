<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Comment;
use App\Http\Controllers\Controller;
use App\ModerationLog;
use App\Post;
use App\Report;
use App\Services\PaginatorService;
use App\Services\ReportService;
use App\Services\SeoService;
use App\Services\UserService;
use App\Support\AdminQuery;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ReportsController extends Controller
{
    private const PER_PAGE = 8;

    private const MONTHS = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр', 5 => 'мая', 6 => 'июн',
        7 => 'июл', 8 => 'авг', 9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    private const SORTS = ['date_desc', 'date_asc'];

    public function __construct(
        private readonly SeoService $seoService,
        private readonly UserService $userService,
        private readonly PaginatorService $paginatorService,
    ) {
    }

    public function index(Request $request)
    {
        $status = array_key_exists((string) $request->query('status'), Report::STATUSES)
            ? (string) $request->query('status')
            : '';
        $filters = AdminQuery::only($request, ['q', 'reason', 'type', 'period', 'sort']);
        $q = $filters['q'] ?? '';
        $reason = array_key_exists($filters['reason'] ?? '', Report::REASONS) ? (string) $filters['reason'] : '';
        $type = array_key_exists($filters['type'] ?? '', Report::TYPES) ? (string) $filters['type'] : '';
        $period = AdminQuery::normalizePeriod($filters['period'] ?? '');
        $sort = in_array($filters['sort'] ?? '', self::SORTS, true) ? (string) $filters['sort'] : 'date_desc';
        $page = max(1, (int) $request->query('page', 1));

        $counts = [
            'all' => Report::query()->count(),
            Report::STATUS_NEW => Report::query()->where('status', Report::STATUS_NEW)->count(),
            Report::STATUS_REVIEWING => Report::query()->where('status', Report::STATUS_REVIEWING)->count(),
            Report::STATUS_CONFIRMED => Report::query()->where('status', Report::STATUS_CONFIRMED)->count(),
            Report::STATUS_REJECTED => Report::query()->where('status', Report::STATUS_REJECTED)->count(),
        ];

        $query = Report::query()->with(['user.profile', 'moderator.profile']);
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($reason !== '') {
            $query->where('reason', $reason);
        }
        if ($type !== '') {
            $query->where('reportable_type', Report::TYPE_CLASSES[$type]);
        }
        if ($q !== '') {
            $query->where(function (Builder $where) use ($q): void {
                $where->where('description', 'like', '%' . $q . '%')
                    ->orWhere('resolution', 'like', '%' . $q . '%')
                    ->orWhereHas('user', function (Builder $users) use ($q): void {
                        $users->where('username', 'like', '%' . $q . '%')
                            ->orWhereHas('profile', function (Builder $profile) use ($q): void {
                                $profile->where('first_name', 'like', '%' . $q . '%')
                                    ->orWhere('last_name', 'like', '%' . $q . '%');
                            });
                    });
            });
        }
        AdminQuery::applyPeriod($query, 'created_at', $period);
        $query->orderBy('created_at', $sort === 'date_asc' ? 'asc' : 'desc')
            ->orderBy('id', $sort === 'date_asc' ? 'asc' : 'desc');

        $reports = $query->paginate(self::PER_PAGE, page: $page);
        if ($reports->total() > 0 && $reports->currentPage() > $reports->lastPage()) {
            abort(404);
        }
        $reports->setCollection($reports->getCollection()->map(fn (Report $report): array => $this->present($report)));

        $tabs = [
            ['label' => 'Все', 'count' => $counts['all'], 'href' => route('admin.reports'), 'active' => $status === ''],
            ['label' => 'Новые', 'count' => $counts[Report::STATUS_NEW], 'href' => route('admin.reports', ['status' => Report::STATUS_NEW]), 'active' => $status === Report::STATUS_NEW],
            ['label' => 'На проверке', 'count' => $counts[Report::STATUS_REVIEWING], 'href' => route('admin.reports', ['status' => Report::STATUS_REVIEWING]), 'active' => $status === Report::STATUS_REVIEWING],
            ['label' => 'Подтверждённые', 'count' => $counts[Report::STATUS_CONFIRMED], 'href' => route('admin.reports', ['status' => Report::STATUS_CONFIRMED]), 'active' => $status === Report::STATUS_CONFIRMED],
            ['label' => 'Отклонённые', 'count' => $counts[Report::STATUS_REJECTED], 'href' => route('admin.reports', ['status' => Report::STATUS_REJECTED]), 'active' => $status === Report::STATUS_REJECTED],
        ];

        $params = array_filter([
            'status' => $status,
            'q' => $q,
            'reason' => $reason,
            'type' => $type,
            'period' => $period,
            'sort' => $filters['sort'] ?? '',
        ], static fn ($value): bool => $value !== '' && $value !== null);

        $pageUrlPattern = AdminQuery::pagePattern(route('admin.reports'), $params);
        $firstPageUrl = AdminQuery::url(route('admin.reports'), $params);
        $sortUrls = [
            'date' => AdminQuery::sortUrl(route('admin.reports'), $params, $sort === 'date_asc' ? 'date_desc' : 'date_asc'),
        ];
        $hasFilters = $q !== '' || $reason !== '' || $type !== '' || $period !== '';
        $resetUrl = route('admin.reports', $status !== '' ? ['status' => $status] : []);
        $firstNew = Report::query()->where('status', Report::STATUS_NEW)->orderBy('id')->value('id');

        $seo = ['title' => 'Жалобы', 'description' => 'Жалобы'];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.reports';
        $reasonOptions = Report::REASONS;
        $typeOptions = Report::TYPES;
        $periodOptions = AdminQuery::periodOptions();
        $paginator = $reports;

        return view('admin.reports.index', compact(
            'seo',
            'user',
            'activeItem',
            'tabs',
            'reports',
            'paginator',
            'pageUrlPattern',
            'firstPageUrl',
            'sortUrls',
            'hasFilters',
            'resetUrl',
            'status',
            'q',
            'reason',
            'type',
            'period',
            'sort',
            'reasonOptions',
            'typeOptions',
            'periodOptions',
            'firstNew',
        ));
    }

    public function show(int $report)
    {
        $model = Report::query()->with(['user.profile', 'moderator.profile'])->findOrFail($report);
        $row = $this->present($model);
        $target = $model->target();

        $moderators = User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles->whereIn('name', ['admin', 'moderator']))
            ->with('profile')
            ->orderBy('username')
            ->get()
            ->map(fn (User $moderator): array => [
                'id' => $moderator->id,
                'name' => trim(((string) ($moderator->profile?->first_name ?? '')) . ' ' . ((string) ($moderator->profile?->last_name ?? ''))) ?: $moderator->username,
            ])
            ->all();

        $history = ModerationLog::query()
            ->with('moderator.profile')
            ->where('subject_type', $model->getMorphClass())
            ->where('subject_id', $model->id)
            ->orderByDesc('id')
            ->get();

        $seo = ['title' => 'Жалоба №' . $model->id, 'description' => 'Жалоба №' . $model->id];
        $user = $this->userService->getCurrentUserWithProfile(Auth::id());
        $activeItem = 'admin.reports';
        $report = $model;

        return view('admin.reports.show', compact('seo', 'user', 'activeItem', 'report', 'row', 'target', 'moderators', 'history'));
    }

    public function take(int $report, ReportService $reports)
    {
        $model = Report::query()->findOrFail($report);
        $reports->take($model, Auth::user());

        return redirect()->route('admin.reports.show', ['report' => $model->id])
            ->with('admin_status', 'Жалоба взята на проверку.');
    }

    public function assign(Request $request, int $report, ReportService $reports)
    {
        $data = $request->validate([
            'moderator_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $model = Report::query()->findOrFail($report);
        $moderator = User::query()->findOrFail($data['moderator_id']);
        if (! $moderator->hasAnyRole(['admin', 'moderator'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'moderator_id' => 'Ответственным можно назначить только администратора или модератора.',
            ]);
        }
        $reports->assign($model, $moderator);

        return redirect()->route('admin.reports.show', ['report' => $model->id])
            ->with('admin_status', 'Ответственный модератор назначен.');
    }

    public function confirm(Request $request, int $report, ReportService $reports)
    {
        $data = $request->validate([
            'resolution' => ['nullable', 'string', 'max:2000'],
            'hide_content' => ['nullable', 'boolean'],
            'ban_author' => ['nullable', 'boolean'],
        ]);
        $model = Report::query()->findOrFail($report);
        $reports->confirm(
            $model,
            Auth::user(),
            $data['resolution'] ?? null,
            (bool) ($data['hide_content'] ?? false),
            (bool) ($data['ban_author'] ?? false),
        );

        return redirect()->route('admin.reports.show', ['report' => $model->id])
            ->with('admin_status', 'Жалоба подтверждена.');
    }

    public function reject(Request $request, int $report, ReportService $reports)
    {
        $data = $request->validate([
            'resolution' => ['nullable', 'string', 'max:2000'],
        ]);
        $model = Report::query()->findOrFail($report);
        $reports->reject($model, Auth::user(), $data['resolution'] ?? null);

        return redirect()->route('admin.reports.show', ['report' => $model->id])
            ->with('admin_status', 'Жалоба отклонена.');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Report $report): array
    {
        $reporter = $report->user;
        $profile = $reporter?->profile;
        $sender = trim(((string) ($profile?->first_name ?? '')) . ' ' . ((string) ($profile?->last_name ?? '')));
        if ($sender === '') {
            $sender = $reporter?->username ?? '—';
        }

        $target = $report->target();
        $typeKey = $report->typeKey();

        if ($target instanceof Post) {
            $object = (string) ($target->name ?: $target->title);
            $image = $target->image_path ? asset($target->image_path) : asset(Post::PLACEHOLDER_IMAGE);
            $objectUrl = route('posts.show', ['slug' => $target->slug]);
        } elseif ($target instanceof Comment) {
            $object = Str::limit(trim(strip_tags((string) $target->message)), 70);
            $postImage = $target->post?->image_path;
            $image = $postImage ? asset($postImage) : asset(Post::PLACEHOLDER_IMAGE);
            $objectUrl = $target->post
                ? route('posts.show', ['slug' => $target->post->slug]) . '#comment-' . $target->id
                : null;
        } elseif ($target instanceof User) {
            $targetProfile = $target->profile;
            $object = trim(((string) ($targetProfile?->first_name ?? '')) . ' ' . ((string) ($targetProfile?->last_name ?? ''))) ?: $target->username;
            $image = $targetProfile?->avatar ? asset($targetProfile->avatar) : asset(Post::PLACEHOLDER_IMAGE);
            $objectUrl = route('user.profile', ['username' => $target->username]);
        } else {
            $object = 'Объект удалён';
            $image = asset(Post::PLACEHOLDER_IMAGE);
            $objectUrl = null;
        }

        $created = $report->created_at;

        return [
            'id' => $report->id,
            'reason' => $report->reasonLabel(),
            'reason_key' => $report->reason,
            'details' => $report->description ?: '—',
            'object' => $object,
            'type' => $report->typeLabel(),
            'type_key' => $typeKey,
            'image' => $image,
            'sender' => $sender,
            'avatar' => $profile?->avatar ? asset($profile->avatar) : null,
            'date' => sprintf('%d %s %d', $created->day, self::MONTHS[$created->month] ?? '', $created->year),
            'time' => $created->format('H:i'),
            'status' => $report->statusLabel(),
            'tone' => $report->statusTone(),
            'status_key' => $report->status,
            'moderator' => $report->moderator
                ? (trim(((string) ($report->moderator->profile?->first_name ?? '')) . ' ' . ((string) ($report->moderator->profile?->last_name ?? ''))) ?: $report->moderator->username)
                : null,
            'url' => route('admin.reports.show', ['report' => $report->id]),
            'object_url' => $objectUrl,
        ];
    }
}
