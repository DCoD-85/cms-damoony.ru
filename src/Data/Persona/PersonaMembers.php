<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;

/**
 * Persona: членство в проектах.
 */
final class PersonaMembers
{
    public function __construct(private readonly Connection $conn)
    {
    }

    public function createMember(
        int $accountId,
        string $project,
        string $alias = '',
        string $role = 'user',
        string $status = 'active',
    ): int {
        $existing = $this->member($accountId, $project, $alias);
        if ($existing !== []) {
            return (int) $existing['id'];
        }

        $this->conn->pdo()->prepare(
            'INSERT INTO project_members (account_id, project, alias, role, status)
             VALUES (:account, :project, :alias, :role, :status)',
        )->execute([
            'account' => $accountId,
            'project' => $project,
            'alias' => $alias,
            'role' => $role,
            'status' => $status,
        ]);

        return (int) $this->conn->pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|array{} */
    public function member(int $accountId, string $project, string $alias = ''): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM project_members
             WHERE account_id = :account AND project = :project AND alias = :alias
             LIMIT 1',
        );
        $stmt->execute(['account' => $accountId, 'project' => $project, 'alias' => $alias]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    /** @return list<array<string, mixed>> */
    public function membersFor(int $accountId): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM project_members WHERE account_id = :account ORDER BY project, alias',
        );
        $stmt->execute(['account' => $accountId]);

        /** @var list<array<string, mixed>> $rows */
        $rows = array_values($stmt->fetchAll() ?: []);

        return $rows;
    }

    public function setMemberStatus(int $memberId, string $status): void
    {
        $this->conn->pdo()->prepare('UPDATE project_members SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $memberId]);
    }
}
