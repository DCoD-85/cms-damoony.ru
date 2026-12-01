<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use PHPUnit\Framework\TestCase;

final class ContentMaintenanceCommandsTest extends TestCase
{
    use ContentCommandsFixtures;

    public function testRemoveRequiresForce(): void
    {
        $result = $this->remove()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'category' => 'hero', 'hash' => 'aaaaaaaaaaaaaaaa'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('--force', $result->errors[0]);
    }

    public function testRemoveQuarantinesContent(): void
    {
        $stored = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode($this->png()), 'mime' => 'image/png'],
            $this->context(),
        );
        self::assertTrue($stored->ok, implode('; ', $stored->errors));

        $result = $this->remove()->run(
            [
                'domain' => 'damoony.ru',
                'allias' => 'www',
                'category' => 'general',
                'hash' => $stored->data['hash'],
                'force' => '1',
            ],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertFileDoesNotExist($this->root . '/content/damoony.ru/www/general/' . $stored->data['hash'] . '.png');
        self::assertNotEmpty(glob($this->root . '/content/.trash/damoony.ru_www_general_*') ?: []);
    }

    public function testListShowsContent(): void
    {
        $stored = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode($this->png()), 'mime' => 'image/png'],
            $this->context(),
        );
        self::assertTrue($stored->ok, implode('; ', $stored->errors));

        $result = $this->listContent()->run(['domain' => 'damoony.ru', 'allias' => 'www'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(1, $result->data['count']);
        self::assertSame($stored->data['hash'], $result->data['rows'][0]['hash']);
        self::assertSame([], $result->data['rows'][0]['page_refs']);
    }

    public function testGcRequiresMode(): void
    {
        $result = $this->gc()->run([], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('--force', $result->errors[0]);
    }

    public function testGcDryReportsOrphans(): void
    {
        $stored = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode($this->png()), 'mime' => 'image/png'],
            $this->context(),
        );
        self::assertTrue($stored->ok, implode('; ', $stored->errors));

        $result = $this->gc()->run(['dry' => '1'], $this->context());

        self::assertTrue($result->ok);
        self::assertFileExists($this->root . '/content/damoony.ru/www/general/' . $stored->data['hash'] . '.png');
    }

    public function testGcKeepsReferencedContent(): void
    {
        $stored = $this->store()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'data_b64' => base64_encode($this->png()), 'mime' => 'image/png'],
            $this->context(),
        );
        self::assertTrue($stored->ok, implode('; ', $stored->errors));

        $metaFile = $this->root . '/content/damoony.ru/www/general/' . $stored->data['hash'] . '.meta.json';
        $meta = json_decode((string) file_get_contents($metaFile), true);
        $meta['page_refs'] = ['__root__'];
        file_put_contents($metaFile, json_encode($meta));

        $result = $this->gc()->run(['force' => '1'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertFileExists($this->root . '/content/damoony.ru/www/general/' . $stored->data['hash'] . '.png');
    }
}
