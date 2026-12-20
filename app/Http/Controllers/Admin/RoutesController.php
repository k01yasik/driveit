<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class RoutesController extends Controller
{
    public function index(): View
    {
        return view('admin.routes.index');
    }
}
