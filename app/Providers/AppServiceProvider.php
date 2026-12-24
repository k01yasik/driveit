<?php

namespace App\Providers;

use App\Comment;
use App\Contracts\ImageStorageInterface;
use App\Services\ImageProcessor;
use App\Services\SettingsService;
use App\Services\Interfaces\ImageProcessorInterface;
use App\Services\Storage\LocalImageStorage;
use App\Observers\CommentObserver;
use App\Observers\PostObserver;
use App\Observers\PostSlugObserver;
use App\Observers\ProfileObserver;
use App\Observers\RatingObserver;
use App\Observers\RipObserver;
use App\Observers\UserObserver;
use App\Observers\SeoObserver;
use App\Post;
use App\Profile;
use App\Rating;
use App\Rip;
use App\Seo;
use App\User;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        try {
            $this->app->make(SettingsService::class)->apply();
        } catch (\Throwable) {
            // До миграций таблицы настроек ещё нет — работаем на значениях по умолчанию.
        }

        Rating::observe(RatingObserver::class);
        Post::observe(PostObserver::class);
        Post::observe(PostSlugObserver::class);
        Comment::observe(CommentObserver::class);
        Rip::observe(RipObserver::class);
        User::observe(UserObserver::class);
        Profile::observe(ProfileObserver::class);
        Seo::observe(SeoObserver::class);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->bind(ImageProcessorInterface::class, ImageProcessor::class);
        $this->app->bind(ImageStorageInterface::class, LocalImageStorage::class);
        $this->app->singleton(SettingsService::class);

        // Сессии при SESSION_DRIVER=redis живут в кэш-сторе «redis» — SessionsService
        // читает их оттуда (SCAN по префиксу кэша). Стор создаётся лениво, без коннекта.
        $this->app->bind(RedisStore::class, static function ($app) {
            $store = $app->make('cache')->store('redis')->getStore();

            if (! $store instanceof RedisStore) {
                throw new \RuntimeException('Кэш-стор «redis» не сконфигурирован.');
            }

            return $store;
        });
    }
}
