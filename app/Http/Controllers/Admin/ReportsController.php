<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(): View
    {
        $tabs = [
            ['label' => 'Все', 'count' => 48, 'href' => route('admin.reports'), 'active' => true],
            ['label' => 'Новые', 'count' => 3, 'alert' => true, 'disabled' => true],
            ['label' => 'На проверке', 'count' => 5, 'disabled' => true],
            ['label' => 'Подтверждённые', 'count' => 29, 'disabled' => true],
            ['label' => 'Отклонённые', 'count' => 11, 'disabled' => true],
        ];

        // Демонстрационные строки макета: раздел жалоб пока без бэкенда.
        $reports = [
            [
                'id' => 1,
                'reason' => 'Спам',
                'details' => 'Ссылка на магазин в ответе',
                'object' => 'Замена тормозных дисков',
                'type' => 'Комментарий',
                'image' => 'images/admin/report-1.jpg',
                'sender' => 'Михаил Орлов',
                'avatar' => 'images/admin/avatar-orlov.jpg',
                'date' => '20 дек 2026',
                'time' => '14:42',
                'status' => 'Новая',
                'tone' => 'warning',
            ],
            [
                'id' => 2,
                'reason' => 'Оскорбление',
                'details' => 'Грубость в адрес автора',
                'object' => 'BMW E46: на что смотреть',
                'type' => 'Комментарий',
                'image' => 'images/admin/report-2.jpg',
                'sender' => 'Алина Ветрова',
                'avatar' => 'images/admin/avatar-vetrova.jpg',
                'date' => '20 дек 2026',
                'time' => '13:58',
                'status' => 'Новая',
                'tone' => 'warning',
            ],
            [
                'id' => 3,
                'reason' => 'Ошибка в маршруте',
                'details' => 'Проезд через мост закрыт',
                'object' => 'По Карелии',
                'type' => 'Маршрут',
                'image' => 'images/admin/report-3.jpg',
                'sender' => 'Павел Морозов',
                'avatar' => 'images/admin/avatar-morozov.jpg',
                'date' => '20 дек 2026',
                'time' => '12:15',
                'status' => 'Новая',
                'tone' => 'warning',
            ],
            [
                'id' => 4,
                'reason' => 'Чужие фотографии',
                'details' => 'Мои снимки без разрешения',
                'object' => 'Первый сезон на MX-5',
                'type' => 'Бортжурнал',
                'image' => 'images/admin/report-4.jpg',
                'sender' => 'Мария Белова',
                'avatar' => 'images/admin/avatar-belova.jpg',
                'date' => '20 дек 2026',
                'time' => '10:30',
                'status' => 'На проверке',
                'tone' => 'scheduled',
            ],
            [
                'id' => 5,
                'reason' => 'Скрытая реклама',
                'details' => 'Промокод в тексте статьи',
                'object' => 'Выбор зимних шин',
                'type' => 'Статья',
                'image' => 'images/admin/report-5.jpg',
                'sender' => 'Денис Котов',
                'avatar' => 'images/admin/avatar-kotov.jpg',
                'date' => '19 дек 2026',
                'time' => '18:24',
                'status' => 'Подтверждена',
                'tone' => 'success',
            ],
            [
                'id' => 6,
                'reason' => 'Дубликат',
                'details' => 'Маршрут уже публиковали',
                'object' => 'Чуйский тракт',
                'type' => 'Маршрут',
                'image' => 'images/admin/report-6.jpg',
                'sender' => 'Иван Крылов',
                'avatar' => 'images/admin/avatar-krylov.jpg',
                'date' => '19 дек 2026',
                'time' => '16:40',
                'status' => 'Отклонена',
                'tone' => 'neutral',
            ],
        ];

        return view('admin.reports.index', compact('tabs', 'reports'));
    }
}
