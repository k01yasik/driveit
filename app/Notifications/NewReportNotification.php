<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Report;
use App\User;

/** Получатель: администратор или модератор — поступила новая жалоба. */
class NewReportNotification extends UserNotification
{
    public function __construct(private readonly Report $report)
    {
    }

    public function title(object $notifiable): string
    {
        return 'Новая жалоба';
    }

    public function body(object $notifiable): string
    {
        $reporter = static::displayName($this->report->user);
        $body = $reporter . ' пожаловался на ' . mb_strtolower($this->report->typeLabel())
            . ': ' . $this->report->reasonLabel() . '.';

        $description = trim((string) $this->report->description);

        return $description === '' ? $body : $body . ' ' . $description;
    }

    public function icon(): string
    {
        return 'message';
    }

    public function url(object $notifiable): ?string
    {
        return route('admin.reports.show', ['report' => $this->report->id]);
    }

    public function actor(): ?User
    {
        return $this->report->user;
    }
}
