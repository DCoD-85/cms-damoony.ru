<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;

/**
 * Persona: персональные сборки (builds).
 */
final class PersonaBuilds
{
    public function __construct(private readonly Connection $conn)
    {
    }

    public function createBuild(
        int $installationId,
        string $version,
        string $file,
        string $sha256,
        int $size,
        string $expiresAt,
    ): int {
        $this->conn->pdo()->prepare(
            'INSERT INTO builds (installation_id, version, file, sha256, size, expires_at)
             VALUES (:installation, :version, :file, :sha, :size, :expires)',
        )->execute([
            'installation' => $installationId,
            'version' => $version,
            'file' => $file,
            'sha' => $sha256,
            'size' => $size,
            'expires' => $expiresAt,
        ]);

        return (int) $this->conn->pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function expiredBuilds(): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM builds WHERE expires_at <= :now ORDER BY id',
        );
        $stmt->execute(['now' => gmdate('Y-m-d H:i:s')]);

        /** @var list<array<string, mixed>> $rows */
        $rows = array_values($stmt->fetchAll() ?: []);

        return $rows;
    }

    public function deleteBuild(int $buildId): void
    {
        $this->conn->pdo()->prepare('DELETE FROM builds WHERE id = :id')->execute(['id' => $buildId]);
    }

    /** @return array<string, mixed>|array{} */
    public function activeBuild(int $installationId): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM builds WHERE installation_id = :installation AND expires_at > :now
             ORDER BY id DESC LIMIT 1',
        );
        $stmt->execute(['installation' => $installationId, 'now' => gmdate('Y-m-d H:i:s')]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    public function incrementDownload(int $buildId): void
    {
        $this->conn->pdo()->prepare('UPDATE builds SET download_count = download_count + 1 WHERE id = :id')
            ->execute(['id' => $buildId]);
    }
}
