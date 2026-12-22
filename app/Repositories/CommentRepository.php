<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\CommentDTO;
use App\DTO\CommentUpdateDTO;
use App\Comment;
use App\Repositories\Interfaces\CommentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CommentRepository implements CommentRepositoryInterface
{
    public function getById(int $id): array
    {
        return Comment::with(['user.profile'])
            ->findOrFail($id)
            ->toArray();
    }

    public function update(CommentUpdateDTO $commentData): void
    {
        Comment::where('id', $commentData->id)
            ->update([
                'user_id' => $commentData->userId,
                'post_id' => $commentData->postId,
                'message' => $commentData->message,
                'is_verified' => $commentData->isVerified,
                'level' => $commentData->level,
                'parent_id' => $commentData->parentId
            ]);
    }

    public function updateMessage(int $id, string $message, bool $resetModeration = true): void
    {
        $payload = ['message' => $message];
        if ($resetModeration) {
            $payload += [
                'is_verified' => false,
                'status' => Comment::STATUS_PENDING,
                'moderated_by' => null,
                'moderated_at' => null,
                'moderation_reason' => null,
            ];
        }

        Comment::whereKey($id)->update($payload);
    }

    public function countByUser(int $userId): int
    {
        return Comment::where('user_id', $userId)->count();
    }

    public function lastCommentAt(int $userId): ?string
    {
        $value = Comment::where('user_id', $userId)->max('created_at');

        return $value !== null ? (string) $value : null;
    }

    public function hasRecentDuplicate(int $userId, string $message, int $minutes): bool
    {
        return Comment::where('user_id', $userId)
            ->where('message', $message)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->exists();
    }

    public function updateStatus(int $id, string $status, ?int $moderatorId = null, ?string $reason = null): void
    {
        $updated = Comment::whereKey($id)->update([
            'status' => $status,
            'is_verified' => $status === Comment::STATUS_PUBLISHED,
            'moderated_by' => $moderatorId,
            'moderated_at' => now(),
            'moderation_reason' => $reason,
        ]);

        if (! $updated) {
            throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())->setModel(Comment::class, [$id]);
        }
    }

    public function toggleVerification(int $id): void
    {
        if (! Comment::whereKey($id)->update(['is_verified' => DB::raw('NOT is_verified')])) {
            throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())->setModel(Comment::class, [$id]);
        }
    }

    public function create(CommentDTO $commentData): array
    {
        $comment = new Comment();
        $comment->user_id = $commentData->userId;
        $comment->post_id = $commentData->postId;
        $comment->message = $commentData->message;
        $comment->is_verified = $commentData->isVerified;
        $comment->level = $commentData->level;
        $comment->parent_id = $commentData->parentId;
        $comment->save();

        return $comment->load('user.profile')->toArray();
    }

    public function getVerifiedCount(): int
    {
        return Comment::verified()->count();
    }

    public function getUnverifiedCount(): int
    {
        return Comment::unverified()->count();
    }

    public function getByPostId(int $postId): array
    {
        return Comment::with(['user.profile'])
            ->where('post_id', $postId)
            ->orderBy('created_at')
            ->get()
            ->toArray();
    }

    public function getPaginated(?int $page = null, ?bool $verified = null): LengthAwarePaginator
    {
        return Comment::with(['user.profile', 'post'])
            ->when($verified !== null, fn ($query) => $query->where('is_verified', $verified))
            ->latest()->orderByDesc('id')
            ->paginate(config('pagination.comments_per_page'), page: $page);
    }

    public function getUnverified(): array
    {
        return Comment::with(['user.profile', 'post'])
            ->unverified()
            ->latest()
            ->get()
            ->toArray();
    }

    public function exists(int $id): bool
    {
        return Comment::where('id', $id)->exists();
    }

    public function isParentValid(int $parentId, int $postId): bool
    {
        return Comment::where('id', $parentId)
            ->where('post_id', $postId)
            ->exists();
    }

    public function getPostIdsForComments(array $ids): array
    {
        return Comment::whereIn('id', $ids)->distinct()->pluck('post_id')
            ->map(fn ($postId): int => (int) $postId)->all();
    }

    public function bulkVerify(array $ids): int
    {
        return Comment::whereIn('id', $ids)
            ->update(['is_verified' => true]);
    }
}
