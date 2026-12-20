<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function general(): View
    {
        return view('admin.settings.general');
    }

    public function publications(): View
    {
        return view('admin.settings.publications');
    }

    public function moderation(): View
    {
        return view('admin.settings.moderation');
    }

    public function notifications(): View
    {
        return view('admin.settings.notifications');
    }

    public function security(): View
    {
        return view('admin.settings.security');
    }

    public function integrations(): View
    {
        return view('admin.settings.integrations');
    }
}
