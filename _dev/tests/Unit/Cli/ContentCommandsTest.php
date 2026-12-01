<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use PHPUnit\Framework\TestCase;

final class ContentCommandsTest extends TestCase
{
    use ContentCommandsFixtures;

    public function testStoreRespectsConfigMaxSize(): void
    {
        $result = $this->store(['content' => ['max_mb' => 0]])->run(
            [
                'domain' => 'damoony.ru',
                'allias' => 'www',
                'category' => 'hero',
                'data_b64' => base64_encode($this->png()),
                'mime' => 'image/png',
            ],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('Файл больше', $result->errors[0]);
    }

    public function testStoreRespectsConfigMinSide(): void
    {
        $result = $this->store(['content' => ['min_side_px' => 2000]])->run(
            [
                'domain' => 'damoony.ru',
                'allias' => 'www',
                'category' => 'hero',
                'data_b64' => base64_encode($this->png()),
                'mime' => 'image/png',
            ],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('слишком маленькое', $result->errors[0]);
    }

    public function testStoreWritesFileAndMeta(): void
    {
        $bytes = $this->png();

        $result = $this->store()->run(
            [
                'domain' => 'damoony.ru',
                'allias' => 'www',
                'category' => 'hero',
                'data_b64' => base64_encode($bytes),
                'mime' => 'image/png',
                'alt' => 'Герой',
            ],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(200, $result->data['width']);
        self::assertSame(200, $result->data['height']);
        self::assertStringStartsWith('/content/damoony.ru/www/hero/', $result->data['url']);

        $hash = $result->data['hash'];
        $file = $this->root . '/content/damoony.ru/www/hero/' . $hash . '.png';
        $metaFile = $this->root . '/content/damoony.ru/www/hero/' . $hash . '.meta.json';

        self::assertFileExists($file);
        self::assertFileExists($metaFile);

        $meta = json_decode((string) file_get_contents($metaFile), true);
        self::assertIsArray($meta);
        self::assertSame('image/png', $meta['mime']);
        self::assertSame('Герой', $meta['alt']);
        self::assertSame([], $meta['page_refs']);
    }

    public function testStoreDeduplicates(): void
    {
        $bytes = base64_encode($this->png());

        $first = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => $bytes, 'mime' => 'image/png'],
            $this->context(),
        );
        $second = $this->store()->run(
            ['domain' => 'damoony3.ru', 'allias' => 'www', 'data_b64' => $bytes, 'mime' => 'image/png'],
            $this->context(),
        );

        self::assertTrue($first->ok, implode('; ', $first->errors));
        self::assertTrue($second->ok, implode('; ', $second->errors));
        self::assertTrue($second->data['deduplicated']);
        self::assertSame($first->data['hash'], $second->data['hash']);
        self::assertCount(1, $second->warnings);
    }

    public function testStoreRejectsBadMime(): void
    {
        $result = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode('x'), 'mime' => 'text/html'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('Недопустимый MIME', $result->errors[0]);
    }

    public function testStoreRejectsSmallImage(): void
    {
        $small = $this->png(50, 50);

        $result = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode($small), 'mime' => 'image/png'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('слишком маленькое', $result->errors[0]);
    }

    public function testStoreRejectsDisallowedDomain(): void
    {
        $result = $this->store()->run(
            ['domain' => 'other.ru', 'allias' => 'www', 'data_b64' => base64_encode($this->png()), 'mime' => 'image/png'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('не найден в domains_app', $result->errors[0]);
    }

    public function testStoreAllowsSvgWithoutDimensions(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>';

        $result = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode($svg), 'mime' => 'image/svg+xml'],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(0, $result->data['width']);
        self::assertStringEndsWith('.svg', (string) $result->data['url']);
    }
}
