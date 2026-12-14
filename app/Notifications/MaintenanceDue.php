<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Car;
use App\MaintenanceReminder;

/** Получатель: владелец машины, у которой подошло ТО. */
class MaintenanceDue extends UserNotification
{
    public function __construct(
        private readonly Car $car,
        private readonly MaintenanceReminder $reminder,
    ) {
    }

    public function title(object $notifiable): string
    {
        return 'Пора на техобслуживание';
    }

    public function body(object $notifiable): string
    {
        return trim($this->carName() . ': ' . (string) $this->reminder->title . $this->dueSuffix()) . '.';
    }

    public function icon(): string
    {
        return 'maintenance';
    }

    public function url(object $notifiable): ?string
    {
        return route('user.maintenance.index', ['username' => $notifiable->username]);
    }

    /** Дедупликация: по reminder_id команда не повторяет непрочитанное уведомление. */
    protected function extraData(object $notifiable): array
    {
        return ['reminder_id' => $this->reminder->id];
    }

    private function carName(): string
    {
        return trim((string) $this->car->make . ' ' . (string) $this->car->model) ?: 'Автомобиль';
    }

    private function dueSuffix(): string
    {
        if ($this->reminder->due_on !== null) {
            return ' (срок: ' . $this->reminder->due_on->format('d.m.Y') . ')';
        }

        if ($this->reminder->due_odometer_km !== null) {
            return ' (пробег: ' . number_format((int) $this->reminder->due_odometer_km, 0, ',', ' ') . ' км)';
        }

        return '';
    }
}
