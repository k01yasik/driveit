<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;

/**
 * App\Post
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property string $name
 * @property string $caption
 * @property string $body
 * @property string $image_path
 * @property int $is_published
 * @property string|null $date_published
 * @property int|null $user_id
 * @property int $views
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Database\Eloquent\Collection|\App\Category[] $categories
 * @property int|null $categories_count
 * @property \Illuminate\Database\Eloquent\Collection|\App\Comment[] $comments
 * @property int|null $comments_count
 * @property \Illuminate\Database\Eloquent\Collection|\App\Rating[] $rating
 * @property int|null $rating_count
 * @property \Illuminate\Database\Eloquent\Collection|\App\Suggest[] $suggest
 * @property int|null $suggest_count
 * @property-read \App\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post query()
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereBody($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereCaption($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereDatePublished($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereImagePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereIsPublished($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereSlug($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|\App\Post whereViews($value)
 * @mixin \Eloquent
 */
class Post extends Model
{
    use HasFactory;
    use Searchable;

    /**
     * Нейтральная заглушка вместо случайного демо-снимка, когда автор не загрузил обложку.
     */
    public const PLACEHOLDER_IMAGE = '/images/admin/post-placeholder.svg';

    public const MODERATION_PENDING = 'pending';
    public const MODERATION_APPROVED = 'approved';
    public const MODERATION_REJECTED = 'rejected';
    public const MODERATION_REVISION = 'revision';

    public const MODERATION_STATUSES = [
        self::MODERATION_PENDING => ['На проверке', 'warning'],
        self::MODERATION_APPROVED => ['Одобрено', 'success'],
        self::MODERATION_REJECTED => ['Отклонено', 'danger'],
        self::MODERATION_REVISION => ['На доработке', 'neutral'],
    ];

    /**
     * @return array{0:string,1:string} [подпись, тон бейджа]
     */
    public static function moderationMeta(?string $status): array
    {
        return self::MODERATION_STATUSES[$status] ?? self::MODERATION_STATUSES[self::MODERATION_APPROVED];
    }


    protected $attributes = [
        'moderation_status' => self::MODERATION_APPROVED,
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'view_count' => 'integer',
        'likes_count' => 'integer',
        'comments_total' => 'integer',
        'reading_time' => 'integer',
    ];

    public function scopePopular($query) {
        return $query->orderBy('view_count', 'desc');
    }

    public function scopeWithComments($query) {
        return $query->withCount('comments')->orderBy('comments_count', 'desc');
    }
    
    public function categories()
    {
        return $this->belongsToMany('App\Category');
    }

    public function user()
    {
        return $this->belongsTo('App\User');
    }

    /**
     * Машина, о которой запись: в макете карточка бортжурнала подписана
     * «Бортжурнал · BMW».
     */
    public function car()
    {
        return $this->belongsTo('App\Car');
    }

    public function routeData()
    {
        return $this->hasOne('App\PostRoute');
    }

    public function comments()
    {
        return $this->hasMany('App\Comment');
    }

    public function moderator()
    {
        return $this->belongsTo('App\User', 'moderated_by');
    }

    public function moderations()
    {
        return $this->hasMany('App\PostModeration');
    }

    public function rating()
    {
        return $this->hasMany('App\Rating');
    }

    public function suggest()
    {
        return $this->hasMany('App\Suggest');
    }

    public function getDatePublishedAttribute($value)
    {
        $date = new Carbon($value);
        Carbon::setLocale('ru');

        return $date->diffForHumans(null,  false, false, 1);
    }

    public function scopePublicationEnabled(Builder $query): Builder
    {
        return $query->where('posts.is_published', true)
            ->whereNull('posts.archived_at')
            ->where('posts.moderation_status', self::MODERATION_APPROVED)
            ->where(function (Builder $car): void {
                $car->whereNull('posts.car_id')
                    ->orWhereDoesntHave('car', function (Builder $journal): void {
                        $journal->whereIn('journal_status', [
                            \App\Car::JOURNAL_PENDING,
                            \App\Car::JOURNAL_HIDDEN,
                            \App\Car::JOURNAL_ARCHIVED,
                        ]);
                    });
            });
    }

    public static function nextScheduledPublication(): ?Carbon
    {
        $date = static::query()->publicationEnabled()
            ->where('posts.date_published', '>', now())->toBase()->min('posts.date_published');

        return $date === null ? null : Carbon::parse($date);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->publicationEnabled()->where(function (Builder $dates): void {
            $dates->whereNull('posts.date_published')->orWhere('posts.date_published', '<=', now());
        });
    }

    public function scopeWithCardStats(Builder $query): Builder
    {
        return $query->withCount([
            'rating as rating_count' => fn (Builder $votes) => $votes->where('rating', 1),
            'comments as comments_count' => fn (Builder $comments) => $comments->verified(),
        ]);
    }

    public function isPublished(): bool
    {
        if (! (bool) $this->is_published || $this->archived_at !== null
            || $this->moderation_status !== self::MODERATION_APPROVED
            || ! ($this->publicationDate()?->lte(now()) ?? true)) {
            return false;
        }

        if ($this->car_id !== null) {
            $status = $this->relationLoaded('car')
                ? $this->car?->journal_status
                : \App\Car::whereKey($this->car_id)->value('journal_status');

            if (in_array($status, [\App\Car::JOURNAL_PENDING, \App\Car::JOURNAL_HIDDEN, \App\Car::JOURNAL_ARCHIVED], true)) {
                return false;
            }
        }

        return true;
    }

    public function changePublication(bool $published): void
    {
        abort_if($published && $this->archived_at !== null, 409, 'Восстановите пост из архива перед публикацией.');

        if ($published ? !$this->isPublished() : (bool) $this->is_published) {
            $this->is_published = $published;
            $this->date_published = $published ? now() : null;
        }
    }

    public function publicationDate(): ?Carbon
    {
        $date = $this->getAttributes()['date_published'] ?? null;

        return $date === null ? null : Carbon::parse($date);
    }

    public function shouldBeSearchable(): bool
    {
        return $this->isPublished();
    }

    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->published();
    }

    public function toSearchableArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->searchableText($this->description),
            'caption' => $this->searchableText($this->caption),
            'body' => $this->searchableText($this->body),
        ];
    }

    /**
     * Текст для поискового индекса: без HTML-разметки и лишних пробелов,
     * чтобы запрос «strong» или «href» не находил запись по тегам.
     */
    private function searchableText(?string $value): string
    {
        $text = preg_replace('/<[^>]*>/', ' ', (string) $value) ?? (string) $value;
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
