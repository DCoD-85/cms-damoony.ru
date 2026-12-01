<?php

declare(strict_types=1);

namespace Damoony\Data\Persona;

use Damoony\Data\Db\Connection;

/**
 * Persona: одноразовые invite-токены.
 */
final class PersonaInvites
{
    public function __construct(private readonly Connection $conn)
    {
    }

    public function createInvite(int $accountId, string $tokenHash, string $expiresAt): int
    {
        $this->conn->pdo()->prepare(
            'INSERT INTO persona_invites (account_id, token_hash, expires_at)
             VALUES (:account, :token, :expires)',
        )->execute(['account' => $accountId, 'token' => $tokenHash, 'expires' => $expiresAt]);

        return (int) $this->conn->pdo()->lastInsertId();
    }

    /** @return array<string, mixed>|array{} */
    public function inviteByToken(string $tokenHash): array
    {
        $stmt = $this->conn->pdo()->prepare(
            'SELECT * FROM persona_invites WHERE token_hash = :token AND used_at IS NULL LIMIT 1',
        );
        $stmt->execute(['token' => $tokenHash]);
        $row = $stmt->fetch();

        return $row === false ? [] : $row;
    }

    public function consumeInvite(int $inviteId): void
    {
        $this->conn->pdo()->prepare('UPDATE persona_invites SET used_at = :used WHERE id = :id')
            ->execute(['used' => gmdate('Y-m-d H:i:s'), 'id' => $inviteId]);
    }
}
