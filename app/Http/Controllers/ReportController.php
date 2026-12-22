<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Приём жалоб с публичной части сайта.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly SettingsService $settings,
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->settings->get('moderation.accept_reports', true), 403, 'Приём жалоб временно отключён.');

        $data = $request->validate([
            'reportable_type' => ['required', 'string', 'in:post,comment,user'],
            'reportable_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'in:' . implode(',', array_keys(\App\Report::REASONS))],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reports->create(
            Auth::user(),
            $data['reportable_type'],
            (int) $data['reportable_id'],
            $data['reason'],
            $data['description'] ?? null,
        );

        return back()->with('report_status', 'Жалоба отправлена. Модераторы проверят её в ближайшее время.');
    }
}
