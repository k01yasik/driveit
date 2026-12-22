<?php

declare(strict_types=1);

namespace App\Services;

use App\Comment;
use App\Notifications\NewReportNotification;
use App\Notifications\ReportResolvedNotification;
use App\Post;
use App\Report;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Система жалоб: приём с сайта, взятие в работу, назначение модератора,
 * подтверждение/отклонение, скрытие контента и блокировка нарушителя.
 */
class ReportService
{
    public function __construct(
        private readonly ModerationLogService $logs,
        private readonly PostService $posts,
        private readonly CommentModerationService $comments,
        private readonly PostModerationService $postModeration,
        private readonly RipService $rips,
        private readonly SettingsService $settings,
    ) {
    }

    public static function modelClass(string $type): ?string
    {
        return Report::TYPE_CLASSES[$type] ?? null;
    }

    /**
     * @throws ValidationException
     */
    public function create(User $reporter, string $type, int $id, string $reason, ?string $description = null): Report
    {
        $class = self::modelClass($type);
        if ($class === null) {
            throw ValidationException::withMessages(['reportable' => 'Неизвестный тип объекта жалобы.']);
        }
        if (! array_key_exists($reason, Report::REASONS)) {
            throw ValidationException::withMessages(['reason' => 'Выберите причину жалобы.']);
        }

        $target = $class::find($id);
        if ($target === null) {
            throw ValidationException::withMessages(['reportable' => 'Объект жалобы не найден.']);
        }

        $ownerId = $target instanceof User ? $target->id : (int) $target->user_id;
        if ($ownerId === $reporter->id) {
            throw ValidationException::withMessages(['reportable' => 'Нельзя пожаловаться на собственный материал.']);
        }

        $duplicate = Report::query()
            ->where('user_id', $reporter->id)
            ->where('reportable_type', $class)
            ->where('reportable_id', $target->getKey())
            ->open()
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['reportable' => 'Вы уже жаловались на этот объект — жалоба уже на проверке.']);
        }

        $description = $description !== null ? trim($description) : null;

        $report = Report::create([
            'user_id' => $reporter->id,
            'reportable_type' => $class,
            'reportable_id' => $target->getKey(),
            'reason' => $reason,
            'description' => $description !== '' ? $description : null,
            'status' => Report::STATUS_NEW,
        ]);

        $this->logs->log('report.created', $report, $reporter, ['reason' => $reason]);
        $this->notifyStaff($report);
        $this->applyAutoModeration($report, $reporter);

        return $report;
    }

    public function take(Report $report, User $moderator): void
    {
        $report->moderator_id = $moderator->id;
        if ($report->status === Report::STATUS_NEW) {
            $report->status = Report::STATUS_REVIEWING;
        }
        $report->save();

        $this->logs->log('report.taken', $report, $moderator);
    }

    public function assign(Report $report, User $moderator): void
    {
        $report->moderator_id = $moderator->id;
        if ($report->status === Report::STATUS_NEW) {
            $report->status = Report::STATUS_REVIEWING;
        }
        $report->save();

        $this->logs->log('report.assigned', $report, $moderator, ['moderator_id' => $moderator->id]);
    }

    public function confirm(Report $report, User $moderator, ?string $resolution = null, bool $hideContent = false, bool $banAuthor = false): void
    {
        DB::transaction(function () use ($report, $moderator, $resolution, $hideContent, $banAuthor): void {
            $report->forceFill([
                'status' => Report::STATUS_CONFIRMED,
                'moderator_id' => $moderator->id,
                'resolution' => $resolution !== null && trim($resolution) !== '' ? trim($resolution) : null,
                'reviewed_at' => now(),
            ])->save();

            if ($hideContent) {
                $this->hideTarget($report, $moderator);
            }
            if ($banAuthor) {
                $this->banAuthor($report, $moderator);
            }

            $this->logs->log('report.confirmed', $report, $moderator, [
                'hide_content' => $hideContent,
                'ban_author' => $banAuthor,
            ]);
        });

        $this->notifyReporter($report);
    }

    public function reject(Report $report, User $moderator, ?string $resolution = null): void
    {
        $report->forceFill([
            'status' => Report::STATUS_REJECTED,
            'moderator_id' => $moderator->id,
            'resolution' => $resolution !== null && trim($resolution) !== '' ? trim($resolution) : null,
            'reviewed_at' => now(),
        ])->save();

        $this->logs->log('report.rejected', $report, $moderator);
        $this->notifyReporter($report);
    }

    /**
     * Автоматическое действие при достижении порога жалоб от разных участников.
     */
    private function applyAutoModeration(Report $report, User $reporter): void
    {
        $action = (string) $this->settings->get('moderation.report_action', 'review');
        $threshold = max(1, (int) $this->settings->get('moderation.report_threshold', 3));

        if ($action === 'notify') {
            return;
        }

        $count = Report::query()
            ->where('reportable_type', $report->reportable_type)
            ->where('reportable_id', $report->reportable_id)
            ->open()
            ->distinct('user_id')
            ->count('user_id');

        if ($count < $threshold) {
            return;
        }

        $target = $report->target();

        if ($action === 'hide') {
            $this->hideTarget($report, $reporter);
            $this->logs->log('report.auto_hidden', $report, $reporter, ['count' => $count]);

            return;
        }

        if ($target instanceof Post && $target->moderation_status !== Post::MODERATION_PENDING) {
            $this->postModeration->submit($target, $reporter);
            $this->logs->log('report.auto_review', $report, $reporter, ['count' => $count]);
        } elseif ($target instanceof Comment && $target->status === Comment::STATUS_PUBLISHED) {
            $this->comments->setStatus($target, Comment::STATUS_PENDING, null, 'Порог жалоб: ' . $count);
            $this->logs->log('report.auto_review', $report, $reporter, ['count' => $count]);
        }
    }

    private function hideTarget(Report $report, User $moderator): void
    {
        $target = $report->target();

        if ($target instanceof Post) {
            if ($target->isPublished() || (bool) $target->is_published) {
                $this->posts->unpublish($target->id);
            }
        } elseif ($target instanceof Comment) {
            $this->comments->setStatus($target, Comment::STATUS_HIDDEN, $moderator, 'Скрыт по жалобе');
        } elseif ($target instanceof User) {
            $this->banUser($target->id, $moderator);
        }
    }

    private function banAuthor(Report $report, User $moderator): void
    {
        $authorId = $report->targetAuthorId();

        if ($authorId !== null) {
            $this->banUser($authorId, $moderator);
        }
    }

    private function banUser(int $userId, User $moderator): void
    {
        if ($userId === $moderator->id) {
            return;
        }

        $user = User::find($userId);
        if ($user === null || $user->hasRole('admin') || $user->rip !== null) {
            return;
        }

        $this->rips->store($userId);
    }

    private function notifyStaff(Report $report): void
    {
        User::query()
            ->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['admin', 'moderator']))
            ->get()
            ->each(function (User $staff) use ($report): void {
                if ($staff->id !== $report->user_id) {
                    $staff->notify(new NewReportNotification($report));
                }
            });
    }

    private function notifyReporter(Report $report): void
    {
        $reporter = $report->user;

        if ($reporter !== null) {
            $reporter->notify(new ReportResolvedNotification($report));
        }
    }
}
