<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Core\App;

use Damoony\Core\App\ApiAccessGuard;
use Damoony\Core\Domain\DomainContext;
use Damoony\Core\Http\Request;
use Damoony\Core\Time\Clock;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Region\RegionContext;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class ApiAccessGuardTest extends TestCase
{
    private Connection $db;

    private MutableApiClock $clock;

    protected function setUp(): void
    {
        $this->db = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $this->db->pdo()->exec(
            'CREATE TABLE api_account_alias (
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
        $this->clock = new MutableApiClock(new DateTimeImmutable('2026-01-01 00:00:00', new DateTimeZone('UTC')));
    }

    public function testGuestGets401(): void
    {
        $response = new ApiAccessGuard()->check($this->context(false, 0), 'news');

        self::assertNotNull($response);
        self::assertSame(401, $response->status);
    }

    public function testTrialIsAllowed(): void
    {
        self::assertNull(new ApiAccessGuard()->check($this->context(true, 7), 'news'));
    }

    public function testHealthIsPublic(): void
    {
        self::assertNull(new ApiAccessGuard()->check($this->context(false, 0), 'health'));
        self::assertNull(new ApiAccessGuard()->check($this->context(false, 0), 'lang/health'));
    }

    public function testExpiredTrialGets402(): void
    {
        $guard = new ApiAccessGuard();
        $guard->check($this->context(true, 7), 'news');
        $this->clock->now = new DateTimeImmutable('2026-01-16 00:00:00', new DateTimeZone('UTC'));

        $response = $guard->check($this->context(true, 7), 'news');

        self::assertNotNull($response);
        self::assertSame(402, $response->status);
    }

    public function testBlockedGets403(): void
    {
        $guard = new ApiAccessGuard();
        $guard->check($this->context(true, 7), 'news');
        $this->db->pdo()->exec("UPDATE api_account_alias SET status = 'blocked'");

        $response = $guard->check($this->context(true, 7), 'news');

        self::assertNotNull($response);
        self::assertSame(403, $response->status);
    }

    private function context(bool $authenticated, int $userId): RegionContext
    {
        $auth = new class ($authenticated, $userId) implements AuthInterface {
            public function __construct(
                private readonly bool $authenticated,
                private readonly int $userId,
            ) {
            }

            public function isAuthenticated(): bool
            {
                return $this->authenticated;
            }

            public function user(): ?array
            {
                return $this->authenticated ? ['id' => $this->userId, 'login' => 'api'] : null;
            }

            public function login(string $login, string $password): bool
            {
                return false;
            }

            public function logout(): void
            {
            }
        };

        return new RegionContext(
            new Request('GET', '/api/news'),
            new DomainContext('example.ru', 'example.ru', 'api', 'default', 'ru', true, null, 'example', 'www'),
            null,
            ['auth' => $auth, 'db' => $this->db, 'clock' => $this->clock],
        );
    }
}

final class MutableApiClock implements Clock
{
    public function __construct(public DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
