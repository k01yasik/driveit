<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Report;
use App\User;

/** Получатель: автор жалобы — обращение рассмотрено. */
class ReportResolvedNotification extends UserNotification
{
    public function __construct(private readonly Report $report)
    {
    }

    public function title(object $notifiable): string
    {
        return $this->report->status === Report::STATUS_CONFIRMED
            ? 'Жалоба подтверждена'
            : 'Жалоба отклонена';
    }

    public function body(object $notifiable): string
    {
        $body = 'Ваша жалоба на ' . mb_strtolower($this->report->typeLabel())
            . ' («' . $this->report->reasonLabel() . '») рассмотрена.';

        if ($this->report->status === Report::STATUS_CONFIRMED) {
            $body .= ' Нарушение подтверждено, меры приняты.';
        } else {
            $body .= ' Нарушение не подтверждено.';
        }

        $resolution = trim((string) $this->report->resolution);

        return $resolution === '' ? $body : $body . ' Комментарий модератора: ' . $resolution;
    }

    public function icon(): string
    {
        return 'message';
    }

    public function url(object $notifiable): ?string
    {
        return null;
    }
}
