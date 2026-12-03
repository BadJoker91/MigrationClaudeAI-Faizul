<?php

declare(strict_types=1);

namespace MedCare\Repository;

use PDO;

/**
 * Replaces legacy app/Model/User.php (md5() compared inside SQL via mysql_*).
 */
final class PdoUserRepository implements UserRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findActiveByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, tenant_id, username, password_hash, full_name, role, email'
            . ' FROM users WHERE username = :username AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['username' => $username]);

        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function touchLastLogin(int $userId): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
