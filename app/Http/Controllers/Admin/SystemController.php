<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\IntegrationHealthService;
use App\Services\ModerationLogService;
use App\Services\SettingsService;
use App\Services\SystemStatusService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function __construct(
        private readonly SystemStatusService $status,
        private readonly SettingsService $settings,
        private readonly UserService $userService,
        private readonly ModerationLogService $logs,
    ) {
    }

    public function index(): View
    {
        return view('admin.system.index', [
            'snapshot' => $this->status->snapshot(),
            'seo' => ['title' => 'Состояние системы', 'description' => 'Очереди, планировщик и внешние сервисы'],
            'user' => $this->userService->getCurrentUserWithProfile(Auth::id()),
            'activeItem' => 'admin.system',
        ]);
    }

    public function check(IntegrationHealthService $health): RedirectResponse
    {
        $result = $health->check();
        $this->settings->setMany(['integrations.health' => $result]);
        $this->logs->log('system.integrations_checked', null, Auth::user());

        return redirect()->route('admin.system')->with('admin_status', 'Проверка внешних сервисов выполнена.');
    }

    public function clearFailed(): RedirectResponse
    {
        $deleted = $this->status->clearFailedJobs();
        $this->logs->log('system.failed_jobs_cleared', null, Auth::user(), ['count' => $deleted]);

        return redirect()->route('admin.system')->with('admin_status', 'Удалено записей failed_jobs: ' . $deleted);
    }
}
