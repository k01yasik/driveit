<?php

namespace App\Services;


use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class UserService
{
    public function __construct(private readonly UserRepositoryInterface $userRepository)
    {
    }

    public function getCurrentUserWithProfile(int $id): array
    {
        return $this->userRepository->getCurrentUserWithProfile($id);
    }

    public function getAllUsers(): array
    {
        return $this->userRepository->getAllUsers();
    }

    public function getAllUnbannedUsers(): array
    {
        return $this->userRepository->getAllUnbannedUsers();
    }

    public function getVerifiedUsers(): array
    {
        return $this->userRepository->getVerifiedUsers();
    }

    public function getUnverifiedUsers(): array
    {
        return $this->userRepository->getUnverifiedUsers();
    }

    public function getBannedUsers(): array
    {
        return $this->userRepository->getBannedUsers();
    }

    public function getUserByUsername(string $username): array
    {
        return $this->userRepository->getUserByUsername($username);
    }

    public function getMessageUser(string $username): array
    {
        return $this->userRepository->getMessageUser($username);
    }

    public function getAllPublicUsers(int $id): array
    {
        return $this->userRepository->getAllPublicUsers($id);
    }

    public function paginatePublicUsers(int $viewerId, string $tab, string $q, int $perPage, int $page): LengthAwarePaginator
    {
        return $this->userRepository->paginatePublicUsers($viewerId, $tab, $q, $perPage, $page);
    }

    public function countPublicUsers(int $viewerId, string $tab, string $q): int
    {
        return $this->userRepository->countPublicUsers($viewerId, $tab, $q);
    }
}
