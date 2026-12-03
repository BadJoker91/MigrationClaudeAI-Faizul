<?php

declare(strict_types=1);

namespace MedCare\Security;

use MedCare\Http\Session;

/**
 * The authenticated clinic user. Every query is scoped by $tenantId.
 */
final class CurrentUser
{
    public function __construct(
        public readonly int $id,
        public readonly int $tenantId,
        public readonly string $username,
        public readonly string $fullName,
        public readonly string $role,
    ) {
    }

    public static function fromSession(Session $session): ?self
    {
        $id       = $session->get('user_id');
        $tenantId = $session->get('tenant_id');
        if (!is_int($id) || !is_int($tenantId) || $id <= 0 || $tenantId <= 0) {
            return null;
        }

        return new self(
            $id,
            $tenantId,
            self::str($session->get('username')),
            self::str($session->get('full_name')),
            self::str($session->get('role')),
        );
    }

    public function storeIn(Session $session): void
    {
        $session->set('user_id', $this->id);
        $session->set('tenant_id', $this->tenantId);
        $session->set('username', $this->username);
        $session->set('full_name', $this->fullName);
        $session->set('role', $this->role);
    }

    private static function str(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
