<?php

declare(strict_types=1);

namespace MedCare\Repository;

interface UserRepositoryInterface
{
    /**
     * Active user by username, including password_hash (never pass it to views or logs).
     *
     * @return array<string, mixed>|null
     */
    public function findActiveByUsername(string $username): ?array;

    public function touchLastLogin(int $userId): void;
}
