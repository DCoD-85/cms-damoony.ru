<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;

/**
 * Persona: установки (installations).
 */
final class PersonaInstallations
{
    public function __construct(private readonly Connection $conn)
    {
    }

    /** @return list<array<string, mixed>> */
    public function pendingInstallations(): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM installations WHERE status = :status ORDER BY id DESC',
        );
        $stmt->execute(['status' => 'pending']);

        /** @var list<array<string, mixed>> $rows */
        $rows = array_values($stmt->fetchAll() ?: []);

        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public function installationsFor(int $accountId): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM installations WHERE account_id = :account ORDER BY id DESC',
        );
        $stmt->execute(['account' => $accountId]);

        /** @var list<array<string, mixed>> $rows */
        $rows = array_values($stmt->fetchAll() ?: []);

        return $rows;
    }

    /**
     * @param list<string> $langs
     * @param list<string> $aliases пусто = все алиасы сценария
     */
    public function createInstallation(
        int $accountId,
        string $domain,
        string $assembly,
        array $langs,
        string $tokenHash,
        string $status = 'pending',
        array $aliases = [],
    ): int {
        $this->conn->pdo()->prepare(
            'INSERT INTO installations (account_id, domain, assembly, langs, aliases, status, token_hash)
             VALUES (:account, :domain, :assembly, :langs, :aliases, :status, :token)',
        )->execute([
            'account' => $accountId,
            'domain' => $domain,
            'assembly' => $assembly,
            'langs' => implode(',', $langs),
            'aliases' => $aliases === [] ? null : implode(',', $aliases),
            'status' => $status,
            'token' => $tokenHash,
        ]);

        return (int) $this->conn->pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|array{} */
    public function installationByToken(string $tokenHash): array
    {
        $stmt = $this->conn->pdo()->prepare('SELECT * FROM installations WHERE token_hash = :token LIMIT 1');
        $stmt->execute(['token' => $tokenHash]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    /** @return array<string, mixed>|array{} */
    public function installationById(int $id): array
    {
        $stmt = $this->conn->pdo()->prepare('SELECT * FROM installations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    public function setInstallationToken(int $installationId, string $tokenHash): void
    {
        $this->conn->pdo()->prepare('UPDATE installations SET token_hash = :token, status = :status WHERE id = :id')
            ->execute(['token' => $tokenHash, 'status' => 'pending', 'id' => $installationId]);
    }

    public function markClaimed(int $installationId): void
    {
        $this->conn->pdo()->prepare(
            'UPDATE installations
             SET claimed_at = :claimed, install_count = install_count + 1, status = :status
             WHERE id = :id',
        )->execute([
            'claimed' => gmdate('Y-m-d H:i:s'),
            'status' => 'active',
            'id' => $installationId,
        ]);
    }

    public function setInstallationStatus(int $installationId, string $status): void
    {
        $this->conn->pdo()->prepare('UPDATE installations SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $installationId]);
    }
}
