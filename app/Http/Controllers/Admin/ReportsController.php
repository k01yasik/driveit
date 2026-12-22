<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(): View
    {
        // Системы жалоб ещё нет (этап 3): показываем честное пустое состояние
        // вместо демо-строк и фиксированных счётчиков макета.
        $tabs = [
            ['label' => 'Все', 'count' => 0, 'href' => route('admin.reports'), 'active' => true],
            ['label' => 'Новые', 'count' => 0, 'disabled' => true],
            ['label' => 'На проверке', 'count' => 0, 'disabled' => true],
            ['label' => 'Подтверждённые', 'count' => 0, 'disabled' => true],
            ['label' => 'Отклонённые', 'count' => 0, 'disabled' => true],
        ];

        $reports = [];

        return view('admin.reports.index', compact('tabs', 'reports'));
    }
}
