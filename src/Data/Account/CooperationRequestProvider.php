<?php

declare(strict_types=1);

namespace Damoony\Data\Account;

use Damoony\Data\Db\DataProvider\AbstractProvider;
use DateTimeImmutable;

/**
 * Локальная заявка на сотрудничество для одного алиаса.
 * Физическая таблица: {prefix}cooperation_request.
 */
final class CooperationRequestProvider extends AbstractProvider
{
    private const FORMAT = 'Y-m-d H:i:s.u';

    public function name(): string
    {
        return 'cooperation_request';
    }

    public function table(): string
    {
        return 'cooperation_request';
    }

    public function create(
        ?int $userId,
        string $name,
        string $email,
        string $message,
        string $choice,
        DateTimeImmutable $now,
    ): int {
        $this->query(
            'INSERT INTO ' . $this->physicalTable()
            . ' (user_id, name, email, message, choice, status, created_at, updated_at)'
            . " VALUES (:user_id, :name, :email, :message, :choice, 'new', :created, :updated)",
            [
                'user_id' => $userId,
                'name' => $name,
                'email' => $email,
                'message' => $message,
                'choice' => $choice,
                'created' => $now->format(self::FORMAT),
                'updated' => $now->format(self::FORMAT),
            ],
        );

        return (int) $this->conn->pdo()->lastInsertId();
    }

    public function hasOpenForUser(int $userId): bool
    {
        $row = $this->query(
            'SELECT 1 FROM ' . $this->physicalTable()
            . " WHERE user_id = :user_id AND status IN ('new', 'in_progress') LIMIT 1",
            ['user_id' => $userId],
        )->fetch();

        return $row !== false;
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 50): array
    {
        $rows = $this->query(
            'SELECT * FROM ' . $this->physicalTable() . ' ORDER BY id DESC LIMIT ' . max(1, $limit),
        )->fetchAll();

        return array_values($rows);
    }
}
