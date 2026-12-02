<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Data\Account;

use Damoony\Data\Account\CooperationRequestProvider;
use Damoony\Data\Db\Connection;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class CooperationRequestProviderTest extends TestCase
{
    public function testCreatesLocalRequest(): void
    {
        $conn = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $conn->pdo()->exec(
            'CREATE TABLE developer_cooperation_request (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                message TEXT NOT NULL,
                choice TEXT NOT NULL,
                status TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
        );

        $provider = new CooperationRequestProvider($conn, 'developer_', 'example.ru', 'developer');
        $now = new DateTimeImmutable('2026-01-01 00:00:00', new DateTimeZone('UTC'));

        $id = $provider->create(7, 'Alice', 'alice@example.ru', 'Need access', 'subscription', $now);

        self::assertSame(1, $id);
        self::assertTrue($provider->hasOpenForUser(7));
        self::assertSame('subscription', $provider->latest()[0]['choice']);
    }
}
