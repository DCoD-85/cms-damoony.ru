<?php

declare(strict_types=1);

namespace Damoony\Data\Admin;

/**
 * Фасад админской аутентификации: логин/2FA/сессии/аккаунты.
 * Реализация — в AdminSessionService, AdminTotpService, AdminAccountService.
 */
final class AdminAuthService
{
    public const SESSION_TTL = 8 * 3600;

    public const ROLE_SUPERADMIN = 'superadmin';
    public const ROLE_DOMAINADMIN = 'domainadmin';

    private readonly AdminSessionService $sessions;
    private readonly AdminTotpService $totp;
    private readonly AdminAccountService $accounts;

    public function __construct(AdminAuthRepository $repo)
    {
        $this->sessions = new AdminSessionService($repo);
        $this->totp = new AdminTotpService($repo);
        $this->accounts = new AdminAccountService($repo);
    }

    /**
     * @return array{token: string, account: array<string, mixed>, role: string, scope: string}|array{challenge: string}|null
     */
    public function login(string $login, string $password, string $ip, string $userAgent): ?array
    {
        return $this->sessions->login($login, $password, $ip, $userAgent);
    }

    /**
     * @return array{token: string, account: array<string, mixed>, role: string, scope: string}|null
     */
    public function completeTotp(string $challenge, string $code, string $ip, string $userAgent): ?array
    {
        return $this->sessions->completeTotp($challenge, $code, $ip, $userAgent);
    }

    /**
     * @return array{enabled: bool, secret: string, uri: string}
     */
    public function totpState(int $accountId): array
    {
        return $this->totp->state($accountId);
    }

    /**
     * @return array{secret: string, uri: string}
     */
    public function startTotp(int $accountId): array
    {
        return $this->totp->start($accountId);
    }

    public function confirmTotp(int $accountId, string $code): bool
    {
        return $this->totp->confirm($accountId, $code);
    }

    public function disableTotp(int $accountId): void
    {
        $this->totp->disable($accountId);
    }

    public function disableTotpByLogin(string $login): void
    {
        $this->totp->disableByLogin($login);
    }

    /**
     * @return array{account: array<string, mixed>, role: string, scope: string, session_id: int}|null
     */
    public function authenticate(string $token): ?array
    {
        return $this->sessions->authenticate($token);
    }

    public function logout(string $token): void
    {
        $this->sessions->logout($token);
    }

    public function changePassword(int $accountId, string $password): void
    {
        $this->accounts->changePassword($accountId, $password);
    }

    public function changePasswordByLogin(string $login, string $password): void
    {
        $this->accounts->changePasswordByLogin($login, $password);
    }

    public function recordAudit(int $accountId, string $action, string $target, string $ip = ''): void
    {
        $this->accounts->recordAudit($accountId, $action, $target, $ip);
    }

    /** @return list<array<string, mixed>> */
    public function accounts(): array
    {
        return $this->accounts->accounts();
    }

    /** @return list<array<string, mixed>> */
    public function membersFor(int $accountId): array
    {
        return $this->accounts->membersFor($accountId);
    }

    /** @return list<array<string, mixed>> */
    public function auditLog(int $limit = 50, int $offset = 0): array
    {
        return $this->accounts->auditLog($limit, $offset);
    }

    public function auditCount(): int
    {
        return $this->accounts->auditCount();
    }

    public function createAdmin(string $login, string $password, string $role, string $scope = ''): int
    {
        return $this->accounts->createAdmin($login, $password, $role, $scope);
    }
}
