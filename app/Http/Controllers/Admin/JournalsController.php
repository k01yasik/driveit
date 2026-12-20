<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class JournalsController extends Controller
{
    public function index(): View
    {
        $journals = [
            [
                'name' => 'BMW 330i E46',
                'meta' => '2003 · 3.0 л',
                'owner' => 'Михаил Орлов',
                'avatar' => '/images/admin/avatar-orlov.jpg',
                'mileage' => '218 400 км',
                'entries' => 37,
                'last_title' => 'Замена масла',
                'last_date' => '20 дек 2026',
                'status' => 'Активен',
                'tone' => 'success',
                'image' => '/images/admin/journal-1.jpg',
            ],
            [
                'name' => 'Mazda MX-5',
                'meta' => '2019 · 2.0 л',
                'owner' => 'Иван Крылов',
                'avatar' => '/images/admin/avatar-krylov.jpg',
                'mileage' => '42 850 км',
                'entries' => 12,
                'last_title' => 'Итоги сезона',
                'last_date' => '19 дек 2026',
                'status' => 'Активен',
                'tone' => 'success',
                'image' => '/images/admin/journal-2.jpg',
            ],
            [
                'name' => 'Toyota Prado',
                'meta' => '2018 · 2.8 л',
                'owner' => 'Олег Волков',
                'avatar' => '/images/admin/avatar-volkov.jpg',
                'mileage' => '124 600 км',
                'entries' => 24,
                'last_title' => 'Подготовка к поездке',
                'last_date' => '18 дек 2026',
                'status' => 'На проверке',
                'tone' => 'warning',
                'image' => '/images/admin/journal-3.jpg',
            ],
            [
                'name' => 'Skoda Octavia',
                'meta' => '2021 · 1.4 л',
                'owner' => 'Алина Ветрова',
                'avatar' => '/images/admin/avatar-vetrova.jpg',
                'mileage' => '68 200 км',
                'entries' => 16,
                'last_title' => 'Зимняя резина',
                'last_date' => '17 дек 2026',
                'status' => 'Активен',
                'tone' => 'success',
                'image' => '/images/admin/journal-4.jpg',
            ],
            [
                'name' => 'Volkswagen Golf',
                'meta' => '2017 · 2.0 л',
                'owner' => 'Павел Морозов',
                'avatar' => '/images/admin/avatar-morozov.jpg',
                'mileage' => '96 320 км',
                'entries' => 21,
                'last_title' => 'Замена дисков',
                'last_date' => '16 дек 2026',
                'status' => 'Активен',
                'tone' => 'success',
                'image' => '/images/admin/journal-5.jpg',
            ],
            [
                'name' => 'Subaru Forester',
                'meta' => '2020 · 2.5 л',
                'owner' => 'Мария Белова',
                'avatar' => '/images/admin/avatar-belova.jpg',
                'mileage' => '83 700 км',
                'entries' => 9,
                'last_title' => 'Новый аккумулятор',
                'last_date' => '15 дек 2026',
                'status' => 'Скрыт',
                'tone' => 'neutral',
                'image' => '/images/admin/journal-6.jpg',
            ],
            [
                'name' => 'Porsche 911',
                'meta' => '1987 · 3.2 л',
                'owner' => 'Денис Котов',
                'avatar' => '/images/admin/avatar-kotov.jpg',
                'mileage' => '142 300 км',
                'entries' => 48,
                'last_title' => 'Реставрация салона',
                'last_date' => '14 дек 2026',
                'status' => 'Активен',
                'tone' => 'success',
                'image' => '/images/admin/journal-7.jpg',
            ],
            [
                'name' => 'Audi A4 Avant',
                'meta' => '2016 · 2.0 л',
                'owner' => 'Антон Соколов',
                'avatar' => '/images/admin/avatar-sokolov.jpg',
                'mileage' => '156 900 км',
                'entries' => 32,
                'last_title' => 'Продажа машины',
                'last_date' => '12 дек 2026',
                'status' => 'В архиве',
                'tone' => 'archive',
                'image' => '/images/admin/journal-8.jpg',
            ],
        ];

        $tabs = [
            ['label' => 'Все', 'count' => 86, 'href' => route('admin.journals'), 'active' => true],
            ['label' => 'Активные', 'count' => 72, 'disabled' => true],
            ['label' => 'На проверке', 'count' => 4, 'disabled' => true],
            ['label' => 'Скрытые', 'count' => 3, 'disabled' => true],
            ['label' => 'В архиве', 'count' => 7, 'disabled' => true],
        ];

        return view('admin.journals.index', compact('journals', 'tabs'));
    }
}
