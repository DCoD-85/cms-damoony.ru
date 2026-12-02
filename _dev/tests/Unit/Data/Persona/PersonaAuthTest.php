<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Data\Persona;

use Damoony\Core\Session\SessionInterface;
use Damoony\Data\Db\Connection;
use Damoony\Data\Persona\PersonaAuth;
use Damoony\Data\Persona\PersonaRepository;
use PHPUnit\Framework\TestCase;

final class PersonaAuthTest extends TestCase
{
    private Connection $conn;

    private PersonaRepository $repo;

    private PersonaSession $session;

    protected function setUp(): void
    {
        $this->conn = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $pdo = $this->conn->pdo();
        $pdo->exec('CREATE TABLE persona_accounts (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE, password_hash TEXT, status TEXT NOT NULL DEFAULT "pending", email_verified_at TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, login TEXT NOT NULL UNIQUE, email TEXT NOT NULL, password_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT "user", status TEXT NOT NULL DEFAULT "active", persona_id INTEGER, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');

        $this->repo = new PersonaRepository($this->conn);
        $this->session = new PersonaSession();
    }

    public function testGlobalUserLoginLinksPersona(): void
    {
        $pdo = $this->conn->pdo();
        $pdo->prepare('INSERT INTO users (login, email, password_hash, status) VALUES (?, ?, ?, ?)')
            ->execute(['alice', 'alice@example.ru', password_hash('secret', PASSWORD_DEFAULT), 'active']);
        $account = $this->repo->createAccount('alice@example.ru', null, 'active');

        $auth = new PersonaAuth($this->session, $this->repo, $this->conn);

        self::assertTrue($auth->login('alice@example.ru', 'secret'));
        self::assertSame(1, $this->session->get('user_id'));
        self::assertSame($account, $this->session->get('persona_id'));
        self::assertSame('alice@example.ru', $auth->user()['email']);
    }

    public function testLegacyPersonaLoginCreatesGlobalUser(): void
    {
        $account = $this->repo->createAccount('bob@example.ru', password_hash('legacy', PASSWORD_DEFAULT), 'active');

        $auth = new PersonaAuth($this->session, $this->repo, $this->conn);

        self::assertTrue($auth->login('bob@example.ru', 'legacy'));
        $user = $this->conn->pdo()->query('SELECT * FROM users')->fetch();
        self::assertIsArray($user);
        self::assertSame('bob@example.ru', $user['email']);
        self::assertSame($account, (int) $user['persona_id']);
        self::assertSame((int) $user['id'], $this->session->get('user_id'));
    }

    public function testWrongPasswordRejected(): void
    {
        $this->repo->createAccount('carol@example.ru', password_hash('secret', PASSWORD_DEFAULT), 'active');
        $auth = new PersonaAuth($this->session, $this->repo, $this->conn);

        self::assertFalse($auth->login('carol@example.ru', 'wrong'));
        self::assertNull($this->session->get('user_id'));
    }
}

final class PersonaSession implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function start(): void
    {
    }

    public function isStarted(): bool
    {
        return true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function regenerate(): void
    {
    }

    public function destroy(): void
    {
        $this->data = [];
    }
}
