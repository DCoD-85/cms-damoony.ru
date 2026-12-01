<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Ainet;

final class DownloadAinetFacadeTest extends AinetFacadeTestCase
{
    public function testDownloadImageValidatesDomain(): void
    {
        $r = $this->facade()->downloadImage('https://upload.wikimedia.org/x.jpg', 'a..ru', 'www', 'cat');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('Invalid domain', $r['error']);
    }

    public function testDownloadImageValidatesAllias(): void
    {
        $r = $this->facade()->downloadImage('https://upload.wikimedia.org/x.jpg', 'example.ru', 'Bad-Name', 'cat');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('Invalid allias', $r['error']);
    }

    public function testDownloadImageValidatesCategory(): void
    {
        $r = $this->facade()->downloadImage('https://upload.wikimedia.org/x.jpg', 'example.ru', 'www', 'bad category!');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('Invalid category', $r['error']);
    }

    public function testDownloadImageSuccess(): void
    {
        $png = $this->makePng(300, 400);
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'image/png'],
            'body' => $png['bytes'],
        ]);

        $r = $this->facade()->downloadImage(
            'https://upload.wikimedia.org/img.png',
            'example.ru',
            'www',
            'coffee',
            'Coffee cup',
        );

        self::assertTrue($r['ok'], (string) json_encode($r));
        self::assertSame($png['bytes'], $r['data']['bytes'], 'Bytes должны совпадать');
        self::assertSame('image/png', $r['data']['mime']);
        self::assertSame(300, $r['data']['width']);
        self::assertSame(400, $r['data']['height']);
        self::assertSame('png', $r['data']['ext']);
        self::assertSame(16, strlen($r['data']['hash']));
        self::assertFalse($r['data']['cached']);
        self::assertSame('Coffee cup', $r['data']['meta']['alt']);
        self::assertSame('https://upload.wikimedia.org/img.png', $r['data']['meta']['source_url']);
    }

    public function testDownloadImageTooSmall(): void
    {
        $png = $this->makePng(50, 50);
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'image/png'],
            'body' => $png['bytes'],
        ]);

        $r = $this->facade()->downloadImage('https://upload.wikimedia.org/img.png', 'example.ru', 'www', 'cat');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('too small', $r['error']);
    }

    public function testDownloadImageWrongMime(): void
    {
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'application/pdf'],
            'body' => '%PDF-1.4...',
        ]);

        $r = $this->facade()->downloadImage('https://upload.wikimedia.org/x.pdf', 'example.ru', 'www', 'cat');
        self::assertFalse($r['ok']);
        self::assertStringContainsString("Blocked MIME 'application/pdf'", $r['error']);
    }

    public function testDownloadImageHttpError(): void
    {
        $this->transport->queueResponse(['status' => 404, 'headers' => [], 'body' => '']);

        $r = $this->facade()->downloadImage('https://upload.wikimedia.org/x.jpg', 'example.ru', 'www', 'cat');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('404', $r['error']);
    }

    public function testDownloadImageNotWhitelisted(): void
    {
        $r = $this->facade()->downloadImage('https://evil.com/x.jpg', 'example.ru', 'www', 'cat');
        self::assertFalse($r['ok']);
        self::assertStringContainsString('whitelist', strtolower($r['error']));
    }

    public function testDownloadImageCached(): void
    {
        $png = $this->makePng(200, 200);
        $this->transport->queueResponse([
            'status' => 200,
            'headers' => ['content-type' => 'image/png'],
            'body' => $png['bytes'],
        ]);
        $facade = $this->facade();
        $url = 'https://upload.wikimedia.org/cached.png';

        $r1 = $facade->downloadImage($url, 'example.ru', 'www', 'cat');
        $r2 = $facade->downloadImage($url, 'example.ru', 'www', 'cat');

        self::assertTrue($r1['ok']);
        self::assertFalse($r1['data']['cached']);
        self::assertTrue($r2['ok']);
        self::assertTrue($r2['data']['cached']);
        self::assertSame($r1['data']['hash'], $r2['data']['hash']);
        self::assertCount(1, $this->transport->getRequestedUrls());
    }
}
