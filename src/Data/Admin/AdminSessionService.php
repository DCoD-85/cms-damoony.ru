<?php

declare(strict_types=1);

namespace Damoony\Data\Admin;

/**
 * Вход в админку: пароль, TOTP-challenge, серверные сессии.
 */
final class AdminSessionService
{
    public function __construct(
        private readonly AdminAuthRepository $repo,
        private readonly int $ttl = AdminAuthService::SESSION_TTL,
    ) {
    }

    /**
     * @return array{token: string, account: array<string, mixed>, role: string, scope: string}|array{challenge: string}|null
     */
    public function login(string $login, string $password, string $ip, string $userAgent): ?array
    {
        $account = $this->repo->accountByLogin(trim($login));
        if ($account === [] || ($account['status'] ?? '') !== 'active') {
            $this->repo->audit(null, 'login.failed', $login, $ip);

            return null;
        }

        $hash = (string) ($account['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            $this->repo->audit((int) $account['id'], 'login.failed', $login, $ip);

            return null;
        }

        $member = $this->pickRole((int) $account['id']);
        if ($member === null) {
            $this->repo->audit((int) $account['id'], 'login.no_role', $login, $ip);

            return null;
        }

        $secret = (string) ($account['totp_secret'] ?? '');
        if ((int) ($account['totp_enabled'] ?? 0) === 1 && $secret !== '') {
            $challenge = bin2hex(random_bytes(32));
            $this->repo->createChallenge(
                (int) $account['id'],
                hash('sha256', $challenge),
                gmdate('Y-m-d H:i:s', time() + 300),
            );

            return ['challenge' => $challenge];
        }

        return $this->issueSession($account, $member, $ip, $userAgent);
    }

    /**
     * @return array{token: string, account: array<string, mixed>, role: string, scope: string}|null
     */
    public function completeTotp(string $challenge, string $code, string $ip, string $userAgent): ?array
    {
        if ($challenge === '' || $code === '') {
            return null;
        }
        $row = $this->repo->challengeByToken(hash('sha256', $challenge));
        if ($row === []) {
            return null;
        }
        if (strtotime((string) $row['expires_at']) < time() || (int) $row['attempts'] >= 5) {
            $this->repo->deleteChallenge((int) $row['id']);

            return null;
        }

        $account = $this->repo->accountById((int) $row['account_id']);
        if ($account === [] || ($account['status'] ?? '') !== 'active') {
            return null;
        }
        $secret = (string) ($account['totp_secret'] ?? '');
        if ($secret === '' || !Totp::verify($secret, $code)) {
            $this->repo->incrementChallenge((int) $row['id']);
            $this->repo->audit((int) $account['id'], 'login.2fa_failed', '', $ip);

            return null;
        }
        $member = $this->pickRole((int) $account['id']);
        if ($member === null) {
            return null;
        }

        $this->repo->deleteChallenge((int) $row['id']);
        $this->repo->audit((int) $account['id'], 'login.2fa_ok', '', $ip);

        return $this->issueSession($account, $member, $ip, $userAgent);
    }

    /**
     * @return array{account: array<string, mixed>, role: string, scope: string, session_id: int}|null
     */
    public function authenticate(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $session = $this->repo->sessionByToken(hash('sha256', $token));
        if ($session === [] || ($session['revoked_at'] ?? null) !== null) {
            return null;
        }
        if (strtotime((string) $session['expires_at']) < time()) {
            return null;
        }

        $account = $this->repo->accountById((int) $session['account_id']);
        if ($account === [] || ($account['status'] ?? '') !== 'active') {
            return null;
        }

        $role = (string) $session['role'];
        $scope = (string) $session['scope'];
        $member = $this->repo->member((int) $account['id'], $role, $scope);
        if ($member === [] || ($member['status'] ?? '') !== 'active') {
            return null;
        }

        $this->repo->touchSession((int) $session['id']);

        return [
            'account' => $account,
            'role' => $role,
            'scope' => $scope,
            'session_id' => (int) $session['id'],
        ];
    }

    public function logout(string $token): void
    {
        if ($token === '') {
            return;
        }

        $session = $this->repo->sessionByToken(hash('sha256', $token));
        if ($session !== []) {
            $this->repo->revokeSession((int) $session['id']);
            $this->repo->audit((int) $session['account_id'], 'logout', '', '');
        }
    }

    /**
     * @param array<string, mixed> $account
     * @param array<string, mixed> $member
     *
     * @return array{token: string, account: array<string, mixed>, role: string, scope: string}
     */
    private function issueSession(array $account, array $member, string $ip, string $userAgent): array
    {
        $role = (string) $member['role'];
        $scope = (string) $member['scope'];
        $token = bin2hex(random_bytes(32));

        $this->repo->createSession(
            (int) $account['id'],
            hash('sha256', $token),
            $role,
            $scope,
            $ip,
            mb_substr($userAgent, 0, 255),
            gmdate('Y-m-d H:i:s', time() + $this->ttl),
        );
        $this->repo->touchLogin((int) $account['id']);
        $this->repo->audit((int) $account['id'], 'login.ok', $role . ':' . $scope, $ip);

        return ['token' => $token, 'account' => $account, 'role' => $role, 'scope' => $scope];
    }

    /** @return array<string, mixed>|null */
    private function pickRole(int $accountId): ?array
    {
        $members = $this->repo->activeMembersFor($accountId);
        foreach ($members as $member) {
            if (($member['role'] ?? '') === AdminAuthService::ROLE_SUPERADMIN) {
                return $member;
            }
        }

        return $members[0] ?? null;
    }
}
