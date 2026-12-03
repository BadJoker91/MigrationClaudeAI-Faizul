<?php

declare(strict_types=1);

namespace MedCare\Service;

use MedCare\Repository\UserRepositoryInterface;
use MedCare\Security\CurrentUser;

/**
 * Replaces legacy User::authenticateLegacy() (md5() compared in SQL).
 */
final class AuthService
{
    /** Valid bcrypt hash used to keep timing similar when the username does not exist. */
    private const DUMMY_HASH = '$2y$12$dkXxes5G8Ywe8RrMOlXzMuRVcErVmx5mrOBq4EWmze2dEiGzvsFy.';

    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function attempt(string $username, string $password): ?CurrentUser
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return null;
        }

        $user = $this->users->findActiveByUsername($username);
        if ($user === null) {
            password_verify($password, self::DUMMY_HASH);

            return null;
        }

        $hash = is_string($user['password_hash'] ?? null) ? $user['password_hash'] : '';
        if (!self::verifyPassword($password, $hash)) {
            return null;
        }

        $id = (int) ($user['id'] ?? 0);
        $this->users->touchLastLogin($id);

        return new CurrentUser(
            $id,
            (int) ($user['tenant_id'] ?? 0),
            (string) ($user['username'] ?? ''),
            (string) ($user['full_name'] ?? ''),
            (string) ($user['role'] ?? ''),
        );
    }

    /** bcrypt/argon2 only (medcare_php8_XX). Legacy MD5 hashes are rejected by design. */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return $hash !== '' && password_verify($password, $hash);
    }
}
