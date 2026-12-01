<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Ainet;

final class AinetFacadeTest extends AinetFacadeTestCase
{
    // === status ===

    public function testStatus(): void
    {
        $result = $this->facade()->status();
        self::assertTrue($result['ok']);
        self::assertSame(['openverse', 'wikimedia'], $result['data']['providers']);
        self::assertSame('openverse', $result['data']['default_provider']);
        self::assertSame(6, $result['data']['whitelist_count']);
        self::assertSame(0, $result['data']['cache_entries']);
        self::assertSame(30, $result['data']['rate_limit']['max']);
    }

    // === searchImages ===

    public function testSearchImagesUnknownProvider(): void
    {
        $result = $this->facade()->searchImages('coffee', 5, 'nonexistent');
        self::assertFalse($result['ok']);
        self::assertStringContainsString('Unknown provider', $result['error']);
        self::assertStringContainsString('openverse', $result['hint']);
    }

    public function testSearchImagesOpenverseSuccess(): void
    {
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/json'],
            'body' => (string) json_encode([
                'results' => [
                    [
                        'url' => 'https://upload.wikimedia.org/c1.jpg',
                        'thumbnail' => 'https://upload.wikimedia.org/t1.jpg',
                        'width' => 1200,
                        'height' => 800,
                        'license' => 'cc0',
                        'creator' => 'Alice',
                    ],
                ],
            ]),
        ]);

        $r = $this->facade()->searchImages('coffee', 5);
        self::assertTrue($r['ok']);
        self::assertSame('openverse', $r['data']['provider']);
        self::assertCount(1, $r['data']['results']);
        self::assertSame('https://upload.wikimedia.org/c1.jpg', $r['data']['results'][0]['url']);
    }

    public function testSearchImagesProviderError(): void
    {
        $this->transport->queueResponse([
            'status' => 503,
            'headers' => [],
            'body' => 'error',
        ]);
        // Явный provider → без auto-fallback
        $r = $this->facade()->searchImages('coffee', 5, 'openverse');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('503', $r['error']);
        self::assertSame('openverse', $r['context']['provider']);
    }

    public function testSearchImagesFallbackToWikimedia(): void
    {
        // Openverse (default) → 503, потом fallback на wikimedia → 200
        $this->transport->queueResponse([
            'status' => 503,
            'headers' => [],
            'body' => 'openverse down',
        ]);
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/json'],
            'body' => (string) json_encode([
                'query' => [
                    'pages' => [
                        '1' => [
                            'title' => 'File:Coffee.jpg',
                            'imageinfo' => [[
                                'url' => 'https://upload.wikimedia.org/coffee.jpg',
                                'thumburl' => 'https://upload.wikimedia.org/coffee_thumb.jpg',
                                'width' => 1200,
                                'height' => 800,
                                'extmetadata' => [
                                    'LicenseShortName' => ['value' => 'CC BY-SA 4.0'],
                                ],
                            ]],
                        ],
                    ],
                ],
            ]),
        ]);

        $r = $this->facade()->searchImages('coffee', 5);
        self::assertTrue($r['ok']);
        self::assertSame('wikimedia', $r['data']['provider']);
        self::assertSame('openverse', $r['data']['fallback_from']);
        self::assertCount(1, $r['data']['results']);
    }

    // === fetchJson ===

    public function testFetchJsonSuccess(): void
    {
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/json'],
            'body' => '{"title":"Coffee","extract":"..."}',
        ]);

        $r = $this->facade()->fetchJson('https://ru.wikipedia.org/api/rest_v1/page/summary/Кофе');
        self::assertTrue($r['ok']);
        self::assertSame('Coffee', $r['data']['json']['title']);
        self::assertSame(200, $r['data']['status']);
        self::assertFalse($r['data']['cached']);
    }

    public function testFetchJsonCachedOnSecondCall(): void
    {
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/json'],
            'body' => '{"x":1}',
        ]);
        $facade = $this->facade();
        $url = 'https://ru.wikipedia.org/api/x';

        $r1 = $facade->fetchJson($url);
        $r2 = $facade->fetchJson($url);

        self::assertTrue($r1['ok']);
        self::assertFalse($r1['data']['cached']);
        self::assertTrue($r2['ok']);
        self::assertTrue($r2['data']['cached'], 'Второй вызов — из кэша');
        self::assertCount(1, $this->transport->getRequestedUrls(), 'HTTP вызван один раз');
    }

    public function testFetchJsonInvalidJson(): void
    {
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'text/html'],
            'body' => 'not-json',
        ]);

        $r = $this->facade()->fetchJson('https://ru.wikipedia.org/x');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('Invalid JSON', $r['error']);
    }

    public function testFetchJsonHttpError(): void
    {
        $this->transport->queueResponse([
            'status' => 404,
            'headers' => [],
            'body' => 'not found',
        ]);

        $r = $this->facade()->fetchJson('https://ru.wikipedia.org/x');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('404', $r['error']);
        self::assertSame(404, $r['context']['status']);
    }

    public function testFetchJsonNotWhitelisted(): void
    {
        $r = $this->facade()->fetchJson('https://evil.com/x');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('whitelist', strtolower($r['error']));
    }

    // === fetchText ===

    public function testFetchTextSuccess(): void
    {
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'text/plain'],
            'body' => 'Hello, world',
        ]);

        $r = $this->facade()->fetchText('https://ru.wikipedia.org/x');
        self::assertTrue($r['ok']);
        self::assertSame('Hello, world', $r['data']['text']);
        self::assertSame(12, $r['data']['size']);
        self::assertFalse($r['data']['cached']);
    }

    // === rate limit ===

    public function testRateLimitBlocksSecondFetch(): void
    {
        $facade = $this->facadeWithRateLimit(1);

        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/json'],
            'body' => '{"ok":true}',
        ]);

        $first = $facade->fetchJson('https://api.github.com/x');
        self::assertTrue($first['ok']);

        // Второй вызов к другому URL — блокируется лимитом до HTTP
        $second = $facade->fetchJson('https://api.github.com/y');
        self::assertFalse($second['ok']);
        self::assertSame('Rate limit exceeded', $second['error']);
        self::assertStringContainsString('Wait ', $second['hint']);
        self::assertStringContainsString('limit: 1/min', $second['hint']);
    }

    public function testRateLimitDoesNotAffectCacheHit(): void
    {
        $facade = $this->facadeWithRateLimit(1);

        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/json'],
            'body' => '{"ok":true}',
        ]);

        $first = $facade->fetchJson('https://api.github.com/x');
        self::assertTrue($first['ok']);
        self::assertFalse($first['data']['cached']);

        // Второй вызов к тому же URL — кэш-хит, лимит не тратится
        $second = $facade->fetchJson('https://api.github.com/x');
        self::assertTrue($second['ok']);
        self::assertTrue($second['data']['cached']);
    }
}
