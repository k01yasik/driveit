<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\DTO\CommentDTO;
use App\DTO\CommentUpdateDTO;

interface CommentRepositoryInterface
{
    /**
     * Get comment by ID
     * 
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function getById(int $id): array;

    /**
     * Update existing comment
     */
    public function update(CommentUpdateDTO $commentData): void;

    public function updateMessage(int $id, string $message, bool $resetModeration = true): void;

    public function countByUser(int $userId): int;

    public function lastCommentAt(int $userId): ?string;

    public function hasRecentDuplicate(int $userId, string $message, int $minutes): bool;

    public function toggleVerification(int $id): void;

    /**
     * Create new comment
     */
    public function create(CommentDTO $commentData): array;

    /**
     * Get count of verified comments
     */
    public function getVerifiedCount(): int;

    /**
     * Get count of unverified comments
     */
    public function getUnverifiedCount(): int;

    /**
     * Get all comments for specific post
     * 
     * @return array<array-key, array{
     *     id: int,
     *     user_id: int,
     *     post_id: int,
     *     message: string,
     *     is_verified: bool,
     *     level: int,
     *     parent_id: int|null,
     *     created_at: string,
     *     updated_at: string,
     *     user: array,
     * }>
     */
    public function getByPostId(int $postId): array;

    /**
     * Get paginated comments list
     * 
     * @param int|null $page Page number for pagination
     * @param bool|null $verified Filter by verification state
     */
    public function getPaginated(?int $page = null, ?bool $verified = null): LengthAwarePaginator;

    /**
     * Сменить статус модерации комментария (pending/published/hidden/spam).
     */
    public function updateStatus(int $id, string $status, ?int $moderatorId = null, ?string $reason = null): void;

    /**
     * Get all unverified comments
     * 
     * @return array<array-key, array{
     *     id: int,
     *     user_id: int,
     *     post_id: int,
     *     message: string,
     *     is_verified: bool,
     *     level: int,
     *     parent_id: int|null,
     *     created_at: string,
     *     updated_at: string,
     *     user: array,
     * }>
     */
    public function getUnverified(): array;

    /** @param list<int> $ids
     *  @return list<int>
     */
    public function getPostIdsForComments(array $ids): array;

    public function bulkVerify(array $ids): int;

    public function exists(int $id): bool;

    public function isParentValid(int $parentId, int $postId): bool;
}
