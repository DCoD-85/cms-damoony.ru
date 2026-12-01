<?php

declare(strict_types=1);

namespace Damoony\Data\Admin;

/**
 * Учётные записи админки: создание, пароли, аудит.
 */
final class AdminAccountService
{
    public function __construct(private readonly AdminAuthRepository $repo)
    {
    }

    public function createAdmin(string $login, string $password, string $role, string $scope = ''): int
    {
        $login = trim($login);
        if (preg_match('/^[a-z0-9_.-]{3,64}$/', $login) !== 1) {
            throw new \RuntimeException('Логин: 3–64 символа, латиница/цифры/._-');
        }
        if (strlen($password) < 10) {
            throw new \RuntimeException('Пароль минимум 10 символов');
        }
        if (!in_array($role, [AdminAuthService::ROLE_SUPERADMIN, AdminAuthService::ROLE_DOMAINADMIN], true)) {
            throw new \RuntimeException('Роль: superadmin или domainadmin');
        }
        if ($role === AdminAuthService::ROLE_DOMAINADMIN && trim($scope) === '') {
            throw new \RuntimeException('Для domainadmin укажите домен');
        }
        if ($this->repo->accountByLogin($login) !== []) {
            throw new \RuntimeException('Логин уже существует');
        }

        $accountId = $this->repo->createAccount($login, password_hash($password, PASSWORD_DEFAULT));
        $this->repo->createMember($accountId, $role, trim($scope));
        $this->repo->audit($accountId, 'account.created', $role . ':' . trim($scope), '');

        return $accountId;
    }

    public function changePassword(int $accountId, string $password): void
    {
        if (strlen($password) < 10) {
            throw new \RuntimeException('Пароль минимум 10 символов');
        }

        $this->repo->updatePassword($accountId, password_hash($password, PASSWORD_DEFAULT));
        $this->repo->revokeAllSessions($accountId);
        $this->repo->audit($accountId, 'password.changed', '', '');
    }

    public function changePasswordByLogin(string $login, string $password): void
    {
        $account = $this->repo->accountByLogin(trim($login));
        if ($account === []) {
            throw new \RuntimeException('Админ не найден: ' . $login);
        }

        $this->changePassword((int) $account['id'], $password);
    }

    public function recordAudit(int $accountId, string $action, string $target, string $ip = ''): void
    {
        $this->repo->audit($accountId, $action, $target, $ip);
    }

    /** @return list<array<string, mixed>> */
    public function accounts(): array
    {
        return $this->repo->accounts();
    }

    /** @return list<array<string, mixed>> */
    public function membersFor(int $accountId): array
    {
        return $this->repo->membersFor($accountId);
    }

    /** @return list<array<string, mixed>> */
    public function auditLog(int $limit = 50, int $offset = 0): array
    {
        return $this->repo->auditLog($limit, $offset);
    }

    public function auditCount(): int
    {
        return $this->repo->auditCount();
    }
}
