<?php

namespace App\Repositories;

use App\Draft as DraftModel;
use App\DTO\DraftDTO;
use App\Repositories\Interfaces\DraftRepositoryInterface;

class DraftRepository implements DraftRepositoryInterface
{
    public function getUserDrafts(int $userId): array
    {
        return DraftModel::where('user_id', $userId)
            ->latest()->orderByDesc('id')
            ->get()
            ->toArray();
    }

    public function getDraft(int $userId, int $draftId): array
    {
        return DraftModel::where('user_id', $userId)->findOrFail($draftId)->toArray();
    }

    public function save(DraftDTO $draft, int $userId): void
    {
        $model = new DraftModel($draft->toArray());
        $model->user_id = $userId;
        $model->saveOrFail();
    }
}
