<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Core\App;

use Damoony\Core\App\AliasAccessGuard;
use Damoony\Core\Domain\DomainContext;
use Damoony\Core\Http\Request;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Time\Clock;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Region\RegionContext;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class AliasAccessGuardTest extends TestCase
{
    private Connection $db;

    private AliasClock $clock;

    protected function setUp(): void
    {
        $this->db = new Connection(['driver' => 'sqlite', 'path' => ':memory:']);
        $this->db->pdo()->exec(
            'CREATE TABLE developer_account_alias (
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
        $this->clock = new AliasClock(new DateTimeImmutable('2026-01-01 00:00:00', new DateTimeZone('UTC')));
    }

    public function testGuestRedirectsToWwwLogin(): void
    {
        $response = new AliasAccessGuard()->check($this->context(false, 0), 'lang');

        self::assertNotNull($response);
        self::assertSame(302, $response->status);
        self::assertStringContainsString('www.damoonyserver.ru/ru/login/', $response->headers['location']);
    }

    public function testActiveTrialAllowed(): void
    {
        self::assertNull(new AliasAccessGuard()->check($this->context(true, 7), 'lang'));
    }

    public function testPaywallIsPublic(): void
    {
        self::assertNull(new AliasAccessGuard()->check($this->context(false, 0), 'lang/paywall'));
    }

    public function testExpiredTrialRedirectsToPaywall(): void
    {
        $guard = new AliasAccessGuard();
        $guard->check($this->context(true, 7), 'lang');
        $this->clock->now = new DateTimeImmutable('2026-01-16 00:00:00', new DateTimeZone('UTC'));

        $response = $guard->check($this->context(true, 7), 'lang');

        self::assertNotNull($response);
        self::assertSame('/ru/paywall/', $response->headers['location']);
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
                return $this->authenticated ? ['id' => $this->userId] : null;
            }

            public function login(string $login, string $password): bool
            {
                return false;
            }

            public function logout(): void
            {
            }
        };

        $site = SiteConfig::fromJson((string) json_encode([
            'domains_app' => [
                'damoony.ru' => [
                    'folder' => 'damoony.ru',
                    'namespace' => 'damoony_ru',
                    'mirrors' => ['damoonyserver.ru' => ['available' => true]],
                    'langs' => ['ru'],
                    'aliases' => [
                        'developer' => ['available' => true, 'langs' => ['ru'], 'access' => 'trial', 'trial_days' => 14],
                    ],
                    'scheme' => 'www',
                    'default_alias' => 'www',
                ],
            ],
        ]));

        return new RegionContext(
            new Request('GET', '/developer/ru/'),
            new DomainContext('developer.damoonyserver.ru', 'damoony.ru', 'developer', 'default', 'ru', true, null, 'damoony_ru', 'www'),
            null,
            ['auth' => $auth, 'db' => $this->db, 'clock' => $this->clock, 'site_config' => $site],
        );
    }
}

final class AliasClock implements Clock
{
    public function __construct(public DateTimeImmutable $now)
    {
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
