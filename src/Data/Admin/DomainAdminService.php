<?php

declare(strict_types=1);

namespace Damoony\Data\Admin;

use Damoony\Data\Db\Connection;

final class DomainAdminService
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId): ?array
    {
        $stmt = $this->db->pdo()->prepare(
            'SELECT * FROM domain_admins WHERE user_id = :id AND status = :status LIMIT 1',
        );
        $stmt->execute(['id' => $userId, 'status' => 'active']);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function isAdmin(int $userId): bool
    {
        return $this->find($userId) !== null;
    }

    public function role(int $userId): ?string
    {
        $row = $this->find($userId);

        return $row === null ? null : (string) ($row['role'] ?? '');
    }

    public function grant(int $userId, string $role = 'domainadmin'): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $update = $this->db->pdo()->prepare(
            'UPDATE domain_admins SET role = :role, status = :status, updated_at = :updated WHERE user_id = :id',
        );
        $update->execute([
            'id' => $userId,
            'role' => $role,
            'status' => 'active',
            'updated' => $now,
        ]);

        if ($update->rowCount() > 0) {
            return;
        }

        $insert = $this->db->pdo()->prepare(
            'INSERT INTO domain_admins (user_id, role, status, created_at, updated_at)'
            . ' VALUES (:id, :role, :status, :created, :updated)',
        );
        $insert->execute([
            'id' => $userId,
            'role' => $role,
            'status' => 'active',
            'created' => $now,
            'updated' => $now,
        ]);
    }

    public function revoke(int $userId): void
    {
        $stmt = $this->db->pdo()->prepare('DELETE FROM domain_admins WHERE user_id = :id');
        $stmt->execute(['id' => $userId]);
    }
}
