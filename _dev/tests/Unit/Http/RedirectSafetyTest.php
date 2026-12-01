<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Http;

use Damoony\Core\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RedirectSafetyTest extends TestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function paths(): iterable
    {
        yield 'root' => ['/', true];
        yield 'relative-root' => ['/about', true];
        yield 'with-query' => ['/about?x=1', true];
        yield 'absolute' => ['https://evil.example/phish', false];
        yield 'protocol-relative' => ['//evil.example', false];
        yield 'no-leading-slash' => ['about', false];
        yield 'empty' => ['', false];
        yield 'backslash' => ['/a\\b', false];
        yield 'newline' => ["/a\nb", false];
        yield 'tab' => ["/a\tb", false];
    }

    #[DataProvider('paths')]
    public function testIsLocalPath(string $path, bool $expected): void
    {
        self::assertSame($expected, Response::isLocalPath($path));
    }

    public function testRedirectLocalRejectsForeignHost(): void
    {
        $response = Response::redirectLocal('https://evil.example/phish');

        self::assertSame(400, $response->status);
        self::assertArrayNotHasKey('location', $response->headers);
    }

    public function testRedirectLocalAllowsLocalPath(): void
    {
        $response = Response::redirectLocal('/about', 307);

        self::assertSame(307, $response->status);
        self::assertSame('/about', $response->headers['location']);
    }
}
