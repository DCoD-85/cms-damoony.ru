<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Data\Admin;

use Damoony\Data\Admin\DomainAdminService;
use Damoony\Data\Db\Connection;
use PHPUnit\Framework\TestCase;

final class DomainAdminServiceTest extends TestCase
{
    public function testGrantAndRevoke(): void
    {
        $conn = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $conn->pdo()->exec(
            'CREATE TABLE domain_admins (
                user_id INTEGER PRIMARY KEY,
                role TEXT NOT NULL,
                status TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
        );

        $service = new DomainAdminService($conn);
        self::assertFalse($service->isAdmin(7));

        $service->grant(7);
        self::assertTrue($service->isAdmin(7));
        self::assertSame('domainadmin', $service->role(7));

        $service->grant(7, 'superadmin');
        self::assertSame('superadmin', $service->role(7));

        $service->revoke(7);
        self::assertFalse($service->isAdmin(7));
    }
}
