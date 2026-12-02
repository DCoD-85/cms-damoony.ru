<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Core\Session\SessionInterface;
use Damoony\Data\Db\Connection;
use Damoony\Data\Db\DataProvider\GlobalUserProvider;

/**
 * Persona-сессия поверх глобального пользователя домена.
 *
 * users — глобальные данные (пароль/email).
 * persona_accounts — локальная persona-запись (membership, installations).
 */
final class PersonaAuth
{
    private const KEY = 'persona_id';
    private const USER_KEY = 'user_id';

    public function __construct(
        private readonly SessionInterface $session,
        private readonly PersonaRepository $repo,
        private readonly ?Connection $db = null,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        $id = (int) $this->session->get(self::KEY, 0);
        if ($id <= 0) {
            return null;
        }

        $account = $this->repo->accountById($id);
        if ($account === [] || ($account['status'] ?? '') !== 'active') {
            $this->logout();

            return null;
        }

        return $account;
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user === null ? null : (int) $user['id'];
    }

    public function login(string $email, string $password): bool
    {
        $email = strtolower(trim($email));

        if ($this->db instanceof Connection) {
            $provider = new GlobalUserProvider($this->db, '', 'local', 'persona');
            $user = $provider->by_email($email);

            if ($user !== []) {
                return $this->loginGlobal($user, $password);
            }
        }

        return $this->loginLegacy($email, $password);
    }

    /** @param array<string, mixed> $user */
    private function loginGlobal(array $user, string $password): bool
    {
        if (($user['status'] ?? '') !== 'active') {
            return false;
        }

        $hash = (string) ($user['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            return false;
        }

        $account = $this->ensurePersona((int) $user['id'], (string) $user['email']);
        if ($account === []) {
            return false;
        }

        $this->startSession((int) $user['id'], (int) $account['id']);

        return true;
    }

    private function loginLegacy(string $email, string $password): bool
    {
        $account = $this->repo->accountByEmail($email);
        if ($account === [] || ($account['status'] ?? '') !== 'active') {
            return false;
        }

        $hash = (string) ($account['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            return false;
        }

        if (!$this->db instanceof Connection) {
            return false;
        }

        $provider = new GlobalUserProvider($this->db, '', 'local', 'persona');
        $userId = $provider->create(
            $this->uniqueLogin($provider, $email),
            $hash,
            (string) $account['email'],
        );
        $this->linkPersona($userId, (int) $account['id']);
        $this->startSession($userId, (int) $account['id']);

        return true;
    }

    /** @return array<string, mixed>|array{} */
    private function ensurePersona(int $userId, string $email): array
    {
        $account = $this->repo->accountByEmail(strtolower($email));
        if ($account === []) {
            $id = $this->repo->createAccount(strtolower($email), null, 'active');
            $account = $this->repo->accountById($id);
        }

        $this->linkPersona($userId, (int) $account['id']);

        return $account;
    }

    private function linkPersona(int $userId, int $personaId): void
    {
        if (!$this->db instanceof Connection) {
            return;
        }

        $this->db->pdo()->prepare('UPDATE users SET persona_id = :pid WHERE id = :id')
            ->execute(['pid' => $personaId, 'id' => $userId]);
    }

    private function uniqueLogin(GlobalUserProvider $provider, string $email): string
    {
        $base = strtolower((string) strstr($email, '@', true));
        $base = preg_replace('/[^a-z0-9_]+/', '_', $base) ?? 'user';
        $base = trim($base, '_');
        if (strlen($base) < 3) {
            $base = 'user';
        }

        $candidate = substr($base, 0, 28);
        $i = 1;
        while ($provider->exists($candidate)) {
            $candidate = substr($base, 0, 24) . '_' . (++$i);
        }

        return $candidate;
    }

    private function startSession(int $userId, int $personaId): void
    {
        $this->session->regenerate();
        $this->session->set(self::USER_KEY, $userId);
        $this->session->set(self::KEY, $personaId);
    }

    public function logout(): void
    {
        $this->session->remove(self::KEY);
        $this->session->remove(self::USER_KEY);
    }

    /** @return array<string, mixed>|array{} */
    public function member(int $accountId, string $project, string $alias = ''): array
    {
        return $this->repo->member($accountId, $project, $alias);
    }

    public function isAdmin(int $accountId, string $project): bool
    {
        $member = $this->repo->member($accountId, $project, '');

        return $member !== [] && ($member['status'] ?? '') === 'active' && ($member['role'] ?? '') === 'admin';
    }
}
