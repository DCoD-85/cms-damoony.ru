<?php

declare(strict_types=1);

namespace Damoony\Data\Account;

use Damoony\Data\Db\DataProvider\AbstractProvider;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Локальное расширение глобального пользователя для одного алиаса.
 * Физическая таблица: {prefix}account_alias.
 */
final class AccountAliasProvider extends AbstractProvider
{
    private const FORMAT = 'Y-m-d H:i:s.u';

    public function name(): string
    {
        return 'account_alias';
    }

    public function table(): string
    {
        return 'account_alias';
    }

    /** @return array<string, mixed>|null */
    public function find(int $userId): ?array
    {
        $row = $this->query(
            'SELECT * FROM ' . $this->physicalTable() . ' WHERE user_id = :user_id LIMIT 1',
            ['user_id' => $userId],
        )->fetch();

        return is_array($row) ? $row : null;
    }

    public function createTrial(int $userId, DateTimeImmutable $start, DateTimeImmutable $end): void
    {
        $now = $start->format(self::FORMAT);
        $this->query(
            'INSERT INTO ' . $this->physicalTable()
            . ' (user_id, plan, status, trial_started_at, trial_ends_at, source, created_at, updated_at)'
            . ' VALUES (:user_id, :plan, :status, :started, :ends, :source, :created, :updated)',
            [
                'user_id' => $userId,
                'plan' => 'trial',
                'status' => 'active',
                'started' => $now,
                'ends' => $end->format(self::FORMAT),
                'source' => 'trial',
                'created' => $now,
                'updated' => $now,
            ],
        );
    }

    public function markExpired(int $userId, DateTimeImmutable $now): void
    {
        $this->query(
            'UPDATE ' . $this->physicalTable()
            . " SET status = 'expired', updated_at = :updated WHERE user_id = :user_id",
            ['user_id' => $userId, 'updated' => $now->format(self::FORMAT)],
        );
    }

    public function setSubscription(int $userId, DateTimeImmutable $start, ?DateTimeImmutable $end): void
    {
        $this->query(
            'UPDATE ' . $this->physicalTable()
            . " SET plan = 'subscription', status = 'active', subscription_started_at = :started,"
            . ' subscription_ends_at = :ends, source = :source, updated_at = :updated'
            . ' WHERE user_id = :user_id',
            [
                'user_id' => $userId,
                'started' => $start->format(self::FORMAT),
                'ends' => $end?->format(self::FORMAT),
                'source' => 'manual',
                'updated' => $start->format(self::FORMAT),
            ],
        );
    }

    public static function parse(?string $value): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat(self::FORMAT, $value, new DateTimeZone('UTC'));

        return $parsed === false ? null : $parsed;
    }
}
