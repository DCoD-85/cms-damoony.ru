<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;

/**
 * Persona: заявки на регистрацию.
 */
final class PersonaRequests
{
    public function __construct(private readonly Connection $conn)
    {
    }

    /**
     * @param list<string> $projects
     */
    public function createRequest(string $name, string $email, string $comment, array $projects = []): int
    {
        $this->conn->pdo()->prepare(
            'INSERT INTO registration_requests (name, email, comment, projects, status)
             VALUES (:name, :email, :comment, :projects, :status)',
        )->execute([
            'name' => $name,
            'email' => $email,
            'comment' => $comment,
            'projects' => json_encode($projects, JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
        ]);

        return (int) $this->conn->pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function pendingRequests(): array
    {
        $stmt = $this->conn->pdo()->prepare(
            "SELECT * FROM registration_requests WHERE status = 'pending' ORDER BY created_at, id",
        );
        $stmt->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = array_values($stmt->fetchAll() ?: []);

        return $rows;
    }

    /** @return array<string, mixed>|array{} */
    public function requestById(int $id): array
    {
        $stmt = $this->conn->pdo()->prepare('SELECT * FROM registration_requests WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    public function decideRequest(int $id, string $status, string $decidedBy): void
    {
        $this->conn->pdo()->prepare(
            'UPDATE registration_requests SET status = :status, decided_at = :decided_at, decided_by = :by
             WHERE id = :id',
        )->execute([
            'status' => $status,
            'decided_at' => gmdate('Y-m-d H:i:s'),
            'by' => $decidedBy,
            'id' => $id,
        ]);
    }
}
