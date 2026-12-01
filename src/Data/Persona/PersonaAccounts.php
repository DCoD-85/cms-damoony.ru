<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;
use PDOException;
use RuntimeException;

/**
 * Persona: учётные записи.
 */
final class PersonaAccounts
{
    public function __construct(private readonly Connection $conn)
    {
    }

    public function createAccount(string $email, ?string $passwordHash = null, string $status = 'pending'): int
    {
        try {
            $this->conn->pdo()->prepare(
                'INSERT INTO persona_accounts (email, password_hash, status) VALUES (:email, :hash, :status)',
            )->execute(['email' => $email, 'hash' => $passwordHash, 'status' => $status]);
        } catch (PDOException $e) {
            throw new RuntimeException('Аккаунт с таким email уже существует', 0, $e);
        }

        return (int) $this->conn->pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|array{} */
    public function accountByEmail(string $email): array
    {
        $stmt = $this->conn->pdo()->prepare('SELECT * FROM persona_accounts WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    /** @return array<string, mixed>|array{} */
    public function accountById(int $id): array
    {
        $stmt = $this->conn->pdo()->prepare('SELECT * FROM persona_accounts WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    public function setAccountPassword(int $accountId, string $passwordHash): void
    {
        $this->conn->pdo()->prepare(
            'UPDATE persona_accounts SET password_hash = :hash, status = :status WHERE id = :id',
        )->execute(['hash' => $passwordHash, 'status' => 'active', 'id' => $accountId]);
    }

    public function accountsCount(): int
    {
        $stmt = $this->conn->pdo()->query('SELECT COUNT(*) FROM persona_accounts');

        return $stmt === false ? 0 : (int) $stmt->fetchColumn();
    }
}
