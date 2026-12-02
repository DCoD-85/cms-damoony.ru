<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Db\DataProvider;

use Damoony\Data\Db\Connection;
use Damoony\Data\Db\DataProvider\GlobalUserProvider;
use PHPUnit\Framework\TestCase;

final class GlobalUserProviderTest extends TestCase
{
    public function testIgnoresAliasPrefix(): void
    {
        $conn = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $conn->pdo()->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                login TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "user",
                status TEXT NOT NULL DEFAULT "active",
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
        );

        $provider = new GlobalUserProvider($conn, 'docs_', 'example.ru', 'docs');
        self::assertSame('users', $provider->physicalTable());

        $id = $provider->create('alice', 'hash', 'alice@example.ru');
        self::assertSame('alice', $provider->by_id($id)['login']);
        self::assertTrue($provider->exists('alice'));
    }
}
