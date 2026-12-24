<?php

declare(strict_types=1);

namespace App\Support;

use App\Car;
use App\Comment;
use App\Post;
use App\Report;
use Throwable;

/**
 * Пункты бокового меню админ-панели DriveIt (порядок и подписи — по макетам Dadmin).
 */
final class AdminNav
{
    /**
     * @return list<array{key:string,label:string,icon:string,route:string,active:list<string>,count?:int,alert?:bool,divider_before?:bool}>
     */
    public static function items(): array
    {
        $reports = [
            'key' => 'reports',
            'label' => 'Жалобы',
            'icon' => 'flag',
            'route' => 'admin.reports',
            'active' => ['admin.reports*'],
            'divider_before' => true,
        ];
        $reportsCount = self::newReports();
        if ($reportsCount > 0) {
            $reports['count'] = $reportsCount;
            $reports['alert'] = true;
        }

        $moderation = [
            'key' => 'moderation',
            'label' => 'Модерация',
            'icon' => 'clipboard-check',
            'route' => 'admin.moderation',
            'active' => ['admin.moderation'],
        ];
        $moderationCount = self::pendingModeration();
        if ($moderationCount > 0) {
            $moderation['count'] = $moderationCount;
            $moderation['alert'] = true;
        }

        $comments = [
            'key' => 'comments',
            'label' => 'Комментарии',
            'icon' => 'message-circle',
            'route' => 'admin.comments',
            'active' => ['admin.comments', 'admin.comments.*', 'admin.comment.*'],
        ];
        $commentsCount = self::pendingComments();
        if ($commentsCount > 0) {
            $comments['count'] = $commentsCount;
        }

        $items = [
            ['key' => 'overview', 'label' => 'Обзор', 'icon' => 'grid', 'route' => 'admin.index', 'active' => ['admin.index']],
            ['key' => 'posts', 'label' => 'Публикации', 'icon' => 'file-text', 'route' => 'admin.posts', 'active' => ['admin.posts', 'admin.posts.*']],
            ['key' => 'journals', 'label' => 'Бортжурналы', 'icon' => 'car', 'route' => 'admin.journals', 'active' => ['admin.journals*']],
            ['key' => 'routes', 'label' => 'Маршруты', 'icon' => 'map-pin', 'route' => 'admin.routes', 'active' => ['admin.routes*']],
            ['key' => 'categories', 'label' => 'Категории', 'icon' => 'folder-plus', 'route' => 'admin.categories', 'active' => ['admin.categories*']],
            ['key' => 'pages', 'label' => 'Страницы', 'icon' => 'scroll-text', 'route' => 'admin.pages', 'active' => ['admin.pages*']],
            ['key' => 'media', 'label' => 'Медиафайлы', 'icon' => 'image', 'route' => 'admin.media', 'active' => ['admin.media*']],
            ['key' => 'content', 'label' => 'Оформление', 'icon' => 'sliders', 'route' => 'admin.content', 'active' => ['admin.content*']],
            $comments,
            [
                'key' => 'users',
                'label' => 'Пользователи',
                'icon' => 'users',
                'route' => 'admin.users',
                'active' => ['admin.users', 'admin.users.*', 'admin.verified', 'admin.unverified', 'admin.banned', 'admin.user.*'],
            ],
            $moderation,
            $reports,
            ['key' => 'statistics', 'label' => 'Статистика', 'icon' => 'bar-chart', 'route' => 'admin.statistics', 'active' => ['admin.statistics*']],
            ['key' => 'seo', 'label' => 'SEO', 'icon' => 'globe', 'route' => 'admin.seo', 'active' => ['admin.seo', 'admin.seo.*', 'seo.*']],
            ['key' => 'settings', 'label' => 'Настройки', 'icon' => 'settings', 'route' => 'admin.settings', 'active' => ['admin.settings*']],
            ['key' => 'sessions', 'label' => 'Сеансы', 'icon' => 'monitor', 'route' => 'admin.sessions', 'active' => ['admin.sessions*']],
            ['key' => 'logs', 'label' => 'Журнал действий', 'icon' => 'file-check', 'route' => 'admin.logs', 'active' => ['admin.logs*']],
            ['key' => 'system', 'label' => 'Состояние системы', 'icon' => 'shield-check', 'route' => 'admin.system', 'active' => ['admin.system*']],
        ];

        // Группы меню по смыслу: аудит показал 18 пунктов одной простынёй.
        $groups = [
            'posts' => 'Контент', 'journals' => 'Контент', 'routes' => 'Контент', 'categories' => 'Контент',
            'pages' => 'Контент', 'media' => 'Контент', 'content' => 'Контент',
            'comments' => 'Сообщество', 'users' => 'Сообщество', 'moderation' => 'Сообщество', 'reports' => 'Сообщество',
            'statistics' => 'Система', 'seo' => 'Система', 'settings' => 'Система', 'sessions' => 'Система',
            'logs' => 'Система', 'system' => 'Система',
        ];
        foreach ($items as &$item) {
            if (isset($groups[$item['key']])) {
                $item['group'] = $groups[$item['key']];
            }
        }
        unset($item);

        $authUser = auth()->user();
        if ($authUser === null || ! $authUser->hasRole('admin')) {
            $adminOnly = ['categories', 'pages', 'media', 'content', 'users', 'moderation', 'statistics', 'seo', 'settings', 'sessions', 'logs', 'system'];
            $items = array_values(array_filter(
                $items,
                static fn (array $item): bool => ! in_array($item['key'], $adminOnly, true),
            ));
        }

        return $items;
    }

    public static function pendingModeration(): int
    {
        try {
            return Post::where('moderation_status', Post::MODERATION_PENDING)->count()
                + Comment::where('status', Comment::STATUS_PENDING)->where('is_verified', false)->count()
                + Car::where('journal_status', Car::JOURNAL_PENDING)->count()
                + Report::where('status', Report::STATUS_NEW)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    public static function pendingComments(): int
    {
        try {
            return Comment::where('status', Comment::STATUS_PENDING)->where('is_verified', false)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    public static function newReports(): int
    {
        try {
            return Report::where('status', Report::STATUS_NEW)->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
