<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class RoutesController extends Controller
{
    public function index(): View
    {
        $routes = [
            [
                'name' => 'По Карелии',
                'cities' => 'Сортавала — Лахденпохья',
                'author' => 'Алина Ветрова',
                'avatar' => '/images/admin/avatar-vetrova.jpg',
                'length' => '43 км',
                'duration' => '50 мин',
                'updated' => '20 дек 2026',
                'status' => 'На проверке',
                'tone' => 'warning',
                'image' => '/images/admin/route-1.jpg',
            ],
            [
                'name' => 'Чуйский тракт',
                'cities' => 'Бийск — Кош-Агач',
                'author' => 'Олег Волков',
                'avatar' => '/images/admin/avatar-volkov.jpg',
                'length' => '595 км',
                'duration' => '9 ч 20 мин',
                'updated' => '19 дек 2026',
                'status' => 'Опубликовано',
                'tone' => 'success',
                'image' => '/images/admin/route-2.jpg',
            ],
            [
                'name' => 'Зимние Хибины',
                'cities' => 'Мурманск — Кировск',
                'author' => 'Мария Белова',
                'avatar' => '/images/admin/avatar-belova.jpg',
                'length' => '210 км',
                'duration' => '3 ч 15 мин',
                'updated' => '18 дек 2026',
                'status' => 'Опубликовано',
                'tone' => 'success',
                'image' => '/images/admin/route-3.jpg',
            ],
            [
                'name' => 'Золотое кольцо',
                'cities' => 'Владимир — Суздаль',
                'author' => 'Михаил Орлов',
                'avatar' => '/images/admin/avatar-orlov.jpg',
                'length' => '36 км',
                'duration' => '45 мин',
                'updated' => '17 дек 2026',
                'status' => 'Черновик',
                'tone' => 'neutral',
                'image' => '/images/admin/route-4.jpg',
            ],
            [
                'name' => 'К подножию Эльбруса',
                'cities' => 'Пятигорск — Терскол',
                'author' => 'Иван Крылов',
                'avatar' => '/images/admin/avatar-krylov.jpg',
                'length' => '155 км',
                'duration' => '2 ч 50 мин',
                'updated' => '16 дек 2026',
                'status' => 'Опубликовано',
                'tone' => 'success',
                'image' => '/images/admin/route-5.jpg',
            ],
            [
                'name' => 'Дорога к Байкалу',
                'cities' => 'Иркутск — Листвянка',
                'author' => 'Павел Морозов',
                'avatar' => '/images/admin/avatar-morozov.jpg',
                'length' => '70 км',
                'duration' => '1 ч 10 мин',
                'updated' => '15 дек 2026',
                'status' => 'На проверке',
                'tone' => 'warning',
                'image' => '/images/admin/route-6.jpg',
            ],
            [
                'name' => 'Вдоль Волги',
                'cities' => 'Казань — Свияжск',
                'author' => 'Антон Соколов',
                'avatar' => '/images/admin/avatar-sokolov.jpg',
                'length' => '65 км',
                'duration' => '1 ч 15 мин',
                'updated' => '14 дек 2026',
                'status' => 'Опубликовано',
                'tone' => 'success',
                'image' => '/images/admin/route-7.jpg',
            ],
            [
                'name' => 'Балтийский берег',
                'cities' => 'Калининград — Балтийск',
                'author' => 'Денис Котов',
                'avatar' => '/images/admin/avatar-kotov.jpg',
                'length' => '48 км',
                'duration' => '55 мин',
                'updated' => '12 дек 2026',
                'status' => 'В архиве',
                'tone' => 'archive',
                'image' => '/images/admin/route-8.jpg',
            ],
        ];

        $tabs = [
            ['label' => 'Все', 'count' => 64, 'href' => route('admin.routes'), 'active' => true],
            ['label' => 'Опубликовано', 'count' => 48, 'disabled' => true],
            ['label' => 'На проверке', 'count' => 6, 'disabled' => true],
            ['label' => 'Черновики', 'count' => 7, 'disabled' => true],
            ['label' => 'В архиве', 'count' => 3, 'disabled' => true],
        ];

        return view('admin.routes.index', compact('routes', 'tabs'));
    }
}
