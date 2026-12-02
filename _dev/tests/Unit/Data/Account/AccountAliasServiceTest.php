<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Data\Account;

use Damoony\Core\Time\Clock;
use Damoony\Data\Account\AccountAliasProvider;
use Damoony\Data\Account\AccountAliasService;
use Damoony\Data\Db\Connection;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class AccountAliasServiceTest extends TestCase
{
    private Connection $conn;

    private AccountAliasProvider $provider;

    private MutableClock $clock;

    protected function setUp(): void
    {
        $this->conn = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $this->conn->pdo()->exec(
            'CREATE TABLE docs_account_alias (
                user_id INTEGER PRIMARY KEY,
                plan TEXT NOT NULL,
                status TEXT NOT NULL,
                trial_started_at TEXT NULL,
                trial_ends_at TEXT NULL,
                subscription_started_at TEXT NULL,
                subscription_ends_at TEXT NULL,
                source TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
        );

        $this->provider = new AccountAliasProvider($this->conn, 'docs_', 'example.ru', 'docs');
        $this->clock = new MutableClock(new DateTimeImmutable('2026-01-01 00:00:00', new DateTimeZone('UTC')));
    }

    public function testFirstAccessCreatesTrial(): void
    {
        $access = $this->service()->access(42);

        self::assertSame('trial', $access->state);
        self::assertSame('trial', $access->plan);
        self::assertNotNull($this->provider->find(42));
        self::assertSame('2026-01-15 00:00:00.000000', $this->provider->find(42)['trial_ends_at']);
    }

    public function testTrialExpires(): void
    {
        $this->service()->access(42);
        $this->clock->now = new DateTimeImmutable('2026-01-15 00:00:01', new DateTimeZone('UTC'));

        $access = $this->service()->access(42);

        self::assertSame('expired', $access->state);
        self::assertSame('expired', $this->provider->find(42)['status']);
    }

    public function testSubscriptionStaysOpenUntilEnd(): void
    {
        $this->service()->access(42);
        $now = $this->clock->now;
        $this->provider->setSubscription(42, $now, $now->modify('+1 month'));

        self::assertSame('subscription', $this->service()->access(42)->state);
    }

    private function service(): AccountAliasService
    {
        return new AccountAliasService($this->provider, $this->clock, 14);
    }
}

final class MutableClock implements Clock
{
    public function __construct(public DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
