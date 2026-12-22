<?php

namespace App;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'username',
        'email',
        'password',
        'provider',
        'provider_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'provider',
        'provider_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'notification_preferences' => 'array',
    ];

    /**
     * Индивидуальная настройка канала уведомления: null — как в глобальных настройках.
     */
    public function notificationPreference(string $event, string $channel): ?bool
    {
        $prefs = $this->notification_preferences;
        if (! is_array($prefs)) {
            return null;
        }
        $value = $prefs[$event][$channel] ?? null;

        return $value === null ? null : (bool) $value;
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function displayName(): string
    {
        $name = trim(((string) ($this->profile?->first_name ?? '')) . ' ' . ((string) ($this->profile?->last_name ?? '')));

        return $name !== '' ? $name : ($this->username ?: 'Без имени');
    }

    public function rip()
    {
        return $this->hasOne(Rip::class);
    }

    public function friends()
    {
        return $this->hasMany(Friend::class);
    }

    public function albums()
    {
        return $this->hasMany(Album::class);
    }

    public function cars()
    {
        return $this->hasMany(Car::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function rating()
    {
        return $this->hasMany(Rating::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function drafts()
    {
        return $this->hasMany(Draft::class);
    }

    /**
     * Канал Reverb для уведомлений — тот же приватный канал, что у личных сообщений
     * (routes/channels.php уже авторизует user.{id}), поэтому клиент слушает один канал.
     */
    public function receivesBroadcastNotificationsOn(object $notification): string
    {
        return 'user.' . $this->id;
    }
}