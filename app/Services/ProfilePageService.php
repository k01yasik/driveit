<?php

declare(strict_types=1);

namespace App\Services;

use App\Album;
use App\MaintenanceReminder;
use App\Post;
use App\Services\Interfaces\FriendServiceInterface;
use App\User;
use Illuminate\Support\Carbon;

/**
 * Данные шапки, сайдбара и владельческих карточек страницы профиля.
 * Всё считается из существующих таблиц: новых таблиц под достижения
 * и заполненность нет.
 */
class ProfilePageService
{
    private const CONTACTS = [
        'vk_url' => ['label' => 'VK', 'icon' => 'vk'],
        'telegram_url' => ['label' => 'Telegram', 'icon' => 'telegram'],
        'youtube_url' => ['label' => 'YouTube', 'icon' => 'youtube'],
    ];

    /** Категории, записи из которых считаются «обслуживанием» для достижения «Автомастер». */
    private const SERVICE_CATEGORIES = ['auto-repairs', 'car-care'];

    public function __construct(
        private readonly FriendServiceInterface $friends,
        private readonly PostCardPresenter $presenter,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(User $profileUser, ?int $viewerId): array
    {
        $profileUser->loadMissing('profile');
        $profile = $profileUser->profile;
        $isOwner = $viewerId === $profileUser->id;
        $name = trim(($profile?->first_name ?? '').' '.($profile?->last_name ?? '')) ?: $profileUser->username;

        $publishedPosts = $profileUser->posts()->published();
        $postsCount = (int) (clone $publishedPosts)->count();
        $viewsCount = (int) (clone $publishedPosts)->sum('views');
        $friendsCount = $this->friends->friendsCount($profileUser->id);

        $cars = $this->cars($profileUser);
        $contacts = $this->contacts($profile);
        $achievements = $this->achievements($profileUser, $postsCount, $viewsCount);

        return [
            'user' => [
                'id' => $profileUser->id,
                'username' => $profileUser->username,
                'name' => $name,
                'initials' => $this->presenter->initials($name),
                'avatar' => $profile?->avatar,
                'cover' => $profile?->cover,
                'about' => $profile?->about,
                'city' => $profile?->city,
                'interests' => $profile?->interests,
                'favorite_car' => $profile?->favorite_car,
                'member_since' => $this->memberSince($profileUser),
            ],
            'isOwner' => $isOwner,
            'relationship' => $viewerId === null ? 'none' : $this->friends->relationship($viewerId, $profileUser->id),
            'stats' => [
                'posts' => [
                    'value' => $postsCount,
                    'display' => self::shortNumber($postsCount),
                    'label' => self::plural($postsCount, 'публикация', 'публикации', 'публикаций'),
                ],
                'friends' => [
                    'value' => $friendsCount,
                    'display' => self::shortNumber($friendsCount),
                    'label' => self::plural($friendsCount, 'друг', 'друга', 'друзей'),
                ],
                'views' => [
                    'value' => $viewsCount,
                    'display' => self::shortNumber($viewsCount),
                    'label' => self::plural($viewsCount, 'просмотр', 'просмотра', 'просмотров'),
                ],
            ],
            'owner' => $isOwner ? $this->ownerData($profileUser) : null,
            'completeness' => $isOwner ? $this->completeness($profileUser, $profile, $cars, $contacts) : null,
            'cars' => $cars,
            'maintenance' => $this->maintenance($profileUser),
            'albums' => $this->albums($profileUser),
            'achievements' => $achievements,
            'contacts' => $contacts,
            'routes' => $this->routes($profileUser),
        ];
    }

    /**
     * Короткая запись числа как в макете: 37, 1.6K → «1,6 тыс.», 24800 → «24,8 тыс.».
     */
    public static function shortNumber(int $number): string
    {
        if ($number >= 1_000_000) {
            return self::trimZero(number_format($number / 1_000_000, 1, ',', ' ')).' млн';
        }

        if ($number >= 1_000) {
            return self::trimZero(number_format($number / 1_000, 1, ',', ' ')).' тыс.';
        }

        return number_format($number, 0, ',', ' ');
    }

    public static function plural(int $number, string $one, string $few, string $many): string
    {
        $mod100 = $number % 100;
        $mod10 = $number % 10;

        if ($mod100 >= 11 && $mod100 <= 14) {
            return $many;
        }

        if ($mod10 === 1) {
            return $one;
        }

        if ($mod10 >= 2 && $mod10 <= 4) {
            return $few;
        }

        return $many;
    }

    private static function trimZero(string $value): string
    {
        return str_ends_with($value, ',0') ? substr($value, 0, -2) : $value;
    }

    private function memberSince(User $user): ?string
    {
        if ($user->created_at === null) {
            return null;
        }

        // «LLLL» (genitive month) Carbon не поддерживает и печатает «1111», поэтому
        // берём формат с днём («15 января 2024») и отбрасываем число
        $formatted = $user->created_at->copy()->locale('ru')->translatedFormat('j F Y');

        return trim(preg_replace('/^\d+\s+/u', '', $formatted)).' года';
    }

    /**
     * @return array{draft: array{id: int, title: string}|null, scheduled_at: string|null}
     */
    private function ownerData(User $user): array
    {
        $draft = $user->drafts()->orderByDesc('updated_at')->orderByDesc('id')->first();
        $scheduled = $user->posts()
            ->where('is_published', true)
            ->whereNull('archived_at')
            ->where('date_published', '>', now())
            ->orderBy('date_published')
            ->first(['id', 'date_published']);

        return [
            'draft' => $draft === null ? null : [
                'id' => (int) $draft->id,
                'title' => $draft->name ?: 'Без названия',
            ],
            'scheduled_at' => $scheduled === null
                ? null
                : Carbon::parse($scheduled->getRawOriginal('date_published'))->locale('ru')->translatedFormat('j F, H:i'),
        ];
    }

    /**
     * @param list<array<string, mixed>> $cars
     * @param list<array<string, mixed>> $contacts
     * @return array{percent: int, title: string, note: string, items: list<array{label: string, done: bool}>}
     */
    private function completeness(User $user, mixed $profile, array $cars, array $contacts): array
    {
        $items = [
            [
                'done' => $user->hasVerifiedEmail(),
                'label' => $user->hasVerifiedEmail() ? 'Подтверждена электронная почта' : 'Подтвердите электронную почту',
            ],
            [
                'done' => filled($profile?->about),
                'label' => filled($profile?->about) ? 'Добавлена информация о себе' : 'Добавьте информацию о себе',
            ],
            [
                'done' => $cars !== [],
                'label' => $cars !== [] ? 'Указан автомобиль' : 'Укажите автомобиль',
            ],
            [
                'done' => $contacts !== [],
                'label' => $contacts !== [] ? 'Заполнены контакты' : 'Заполните дополнительные контакты',
            ],
        ];

        $done = count(array_filter($items, fn (array $item): bool => $item['done']));
        $percent = (int) round($done / count($items) * 100);

        return [
            'percent' => $percent,
            'title' => $percent >= 75 ? 'Отлично!' : ($percent >= 50 ? 'Хорошо' : 'Заполните профиль'),
            'note' => $percent === 100 ? 'Профиль заполнен полностью.' : 'Профиль почти заполнен.',
            'items' => $items,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function contacts(mixed $profile): array
    {
        if ($profile === null) {
            return [];
        }

        $rows = [];
        foreach (self::CONTACTS as $field => $meta) {
            $url = trim((string) ($profile->{$field} ?? ''));
            if ($url === '') {
                continue;
            }

            $rows[] = [
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'url' => $url,
                'text' => preg_replace('~^https?://(www\.)?~i', '', rtrim($url, '/')),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function cars(User $user): array
    {
        $cars = $user->cars()->with('album')->orderByDesc('is_primary')->orderBy('id')->get();

        return $cars->map(function ($car) use ($user): array {
            $specs = array_filter([
                $car->body,
                $car->engine_volume !== null ? rtrim(rtrim(number_format((float) $car->engine_volume, 1, '.', ''), '0'), '.').' л' : null,
                $car->power_hp !== null ? $car->power_hp.' л.с.' : null,
            ]);

            $image = $car->album?->cover ?: $car->album?->images()->orderByDesc('id')->value('url');
            if (!$image && $car->album) {
                $image = $car->album->images()->orderByDesc('id')->value('url_thumbnail');
            }

            return [
                'id' => $car->id,
                'name' => trim($car->make.' '.$car->model),
                'specs' => implode(', ', $specs),
                'year' => $car->year,
                'is_primary' => (bool) $car->is_primary,
                'image' => $image,
                'album' => $car->album === null ? null : [
                    'name' => $car->album->name,
                    'url' => route('user.albums.show', ['username' => $user->username, 'albumname' => $car->album->name]),
                ],
            ];
        })->values()->all();
    }

    /**
     * @return array{car: string, title: string, due: string|null}|null
     */
    private function maintenance(User $user): ?array
    {
        $reminder = MaintenanceReminder::forOwner($user->id)
            ->whereNull('completed_at')
            ->with('car')
            ->orderByRaw('due_on IS NULL')
            ->orderBy('due_on')
            ->orderBy('id')
            ->first();

        if ($reminder === null || $reminder->car === null) {
            return null;
        }

        $due = null;
        if ($reminder->due_odometer_km !== null) {
            $due = 'К '.number_format($reminder->due_odometer_km, 0, ',', ' ').' км';
        } elseif ($reminder->due_on !== null) {
            $due = 'До '.$reminder->due_on->copy()->locale('ru')->translatedFormat('j F Y');
        }

        return [
            'car' => trim($reminder->car->make.' '.$reminder->car->model),
            'title' => $reminder->title,
            'due' => $due,
        ];
    }

    /**
     * @return list<array{name: string, url: string, cover: string}>
     */
    private function albums(User $user): array
    {
        return $user->albums()
            ->where('name', '<>', Album::POSTS_NAME)
            ->orderByDesc('id')
            ->take(2)
            ->get()
            ->map(fn (Album $album): array => [
                'name' => $album->name,
                'url' => route('user.albums.show', ['username' => $user->username, 'albumname' => $album->name]),
                'cover' => $album->cover
                    ?: ($album->images()->orderByDesc('id')->value('url_thumbnail')
                        ?: asset('images/rd/photo/profile-road.webp')),
            ])
            ->values()
            ->all();
    }

    /**
     * Достижения по правилам из уже существующих данных, без таблицы хранения.
     *
     * @return list<array{title: string, note: string, image: string, slug: string}>
     */
    private function achievements(User $user, int $postsCount, int $viewsCount): array
    {
        $routesCount = (int) $user->posts()->published()
            ->whereHas('categories', fn ($query) => $query->where('name', 'routes'))
            ->count();
        $serviceCount = (int) $user->posts()->published()
            ->whereHas('categories', fn ($query) => $query->whereIn('name', self::SERVICE_CATEGORIES))
            ->count();

        $rules = [
            ['slug' => 'traveler', 'title' => 'Путешественник', 'note' => '5 маршрутов', 'earned' => $routesCount >= 5],
            ['slug' => 'master', 'title' => 'Автомастер', 'note' => '10+ записей об обслуживании', 'earned' => $serviceCount >= 10],
            ['slug' => 'author', 'title' => 'Автор', 'note' => '20+ статей и постов', 'earned' => $postsCount >= 20],
            ['slug' => 'active', 'title' => 'Активный', 'note' => '1 000+ просмотров', 'earned' => $viewsCount >= 1000],
        ];

        $earned = [];
        foreach ($rules as $rule) {
            if (!$rule['earned']) {
                continue;
            }

            unset($rule['earned']);
            $rule['image'] = asset('images/rd/profile/badge-'.$rule['slug'].'.webp');
            $earned[] = $rule;
        }

        return $earned;
    }

    /**
     * @return list<array{title: string, url: string, image: string, date: string|null}>
     */
    private function routes(User $user): array
    {
        return $user->posts()->published()
            ->whereHas('categories', fn ($query) => $query->where('name', 'routes'))
            ->select(['posts.id', 'posts.slug', 'posts.name', 'posts.image_path'])
            ->addSelect('posts.date_published as published_raw')
            ->orderByDesc('posts.date_published')
            ->orderByDesc('posts.id')
            ->take(2)
            ->get()
            ->map(function (Post $post) use ($user): array {
                $raw = $post->getRawOriginal('date_published');

                return [
                    'title' => $post->name,
                    'url' => route('posts.show', ['slug' => $post->slug]),
                    'image' => $post->image_path ?: asset('images/rd/photo/profile-road.webp'),
                    'date' => $raw === null ? null : Carbon::parse($raw)->locale('ru')->translatedFormat('j F Y'),
                ];
            })
            ->values()
            ->all();
    }
}
