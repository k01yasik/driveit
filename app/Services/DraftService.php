<?php

namespace App\Services;

use App\DTO\DraftDTO;
use App\Repositories\Interfaces\DraftRepositoryInterface;

class DraftService
{
    public function __construct(
        private DraftRepositoryInterface $draftRepository
    ) {
    }

    /**
     * Get all drafts for a user
     *
     * @param int $userId
     * @return array
     */
    public function getUserDrafts(int $userId): array
    {
        return $this->draftRepository->getUserDrafts($userId);
    }

    public function getDraft(int $userId, int $draftId): array
    {
        return $this->draftRepository->getDraft($userId, $draftId);
    }

    public function save(DraftDTO $draft, int $userId): void
    {
        $this->draftRepository->save($draft, $userId);
    }
}
