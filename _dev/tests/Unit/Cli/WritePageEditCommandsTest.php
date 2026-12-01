<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

final class WritePageEditCommandsTest extends PageEditCommandsTestCase
{
    public function testWriteCompilesBlocks(): void
    {
        $json = json_encode([['type' => 'h1', 'content' => 'Привет'], ['type' => 'text', 'content' => 'Абзац']]);

        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => (string) $json],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(2, $result->data['blocks']);

        $php = (string) file_get_contents($this->root . '/app/damoony.ru/www/algoritm/about/algoritm_about.php');
        self::assertStringContainsString('Привет', $php);
        self::assertStringContainsString('Абзац', $php);

        $editor = json_decode((string) file_get_contents($this->root . '/app/damoony.ru/www/algoritm/about/algoritm_about.editor.json'), true);
        self::assertIsArray($editor);
        self::assertCount(2, $editor);
    }

    public function testWriteFromJsonFile(): void
    {
        $file = $this->root . '/blocks.json';
        file_put_contents($file, json_encode([['type' => 'text', 'content' => 'Из файла']]));

        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json_file' => $file],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertStringContainsString(
            'Из файла',
            (string) file_get_contents($this->root . '/app/damoony.ru/www/algoritm/about/algoritm_about.php'),
        );
    }

    public function testWriteRejectsInvalidJson(): void
    {
        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => '{broken'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('Некорректный JSON', $result->errors[0]);
    }

    public function testWriteRejectsMissingPage(): void
    {
        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'ghost', 'json' => '[]'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('page:new', $result->errors[0]);
    }

    public function testWriteDryRunDoesNotTouchFile(): void
    {
        $before = (string) file_get_contents($this->root . '/app/damoony.ru/www/algoritm/about/algoritm_about.php');

        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => '[{"type":"h1","content":"X"}]'],
            $this->dryRunContext(),
        );

        self::assertTrue($result->ok);
        self::assertSame($before, (string) file_get_contents($this->root . '/app/damoony.ru/www/algoritm/about/algoritm_about.php'));
    }

    public function testWriteUpdatesContentRefs(): void
    {
        $contentDir = $this->root . '/content/damoony.ru/www/general';
        mkdir($contentDir, 0o775, true);
        $metaFile = $contentDir . '/' . self::HASH . '.meta.json';
        file_put_contents($metaFile, json_encode(['mime' => 'image/png', 'page_refs' => []]));

        $url = '/content/damoony.ru/www/general/' . self::HASH . '.png';
        $json = json_encode([['type' => 'img', 'content' => $url, 'alt' => 'Pic']]);

        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => (string) $json],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(1, $result->data['content_refs_updated']);

        $meta = json_decode((string) file_get_contents($metaFile), true);
        self::assertIsArray($meta);
        self::assertSame(['about'], $meta['page_refs']);
    }

    public function testWriteRemovesStaleRefs(): void
    {
        $contentDir = $this->root . '/content/damoony.ru/www/general';
        mkdir($contentDir, 0o775, true);
        $metaFile = $contentDir . '/' . self::HASH . '.meta.json';
        file_put_contents($metaFile, json_encode(['page_refs' => []]));

        $url = '/content/damoony.ru/www/general/' . self::HASH . '.png';
        $withImage = json_encode([['type' => 'img', 'content' => $url, 'alt' => 'Pic']]);

        $first = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => (string) $withImage],
            $this->context(),
        );
        self::assertTrue($first->ok, implode('; ', $first->errors));
        self::assertSame(1, $first->data['content_refs_updated']);

        $second = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => '[{"type":"p","content":"без картинки"}]'],
            $this->context(),
        );

        self::assertTrue($second->ok, implode('; ', $second->errors));
        self::assertSame(1, $second->data['content_refs_updated']);

        $meta = json_decode((string) file_get_contents($metaFile), true);
        self::assertIsArray($meta);
        self::assertSame([], $meta['page_refs']);
    }

    public function testWriteIgnoresForeignDomainRefs(): void
    {
        $foreignMeta = $this->root . '/content/other.ru/www/general/' . self::HASH . '.meta.json';
        mkdir(dirname($foreignMeta), 0o775, true);
        file_put_contents($foreignMeta, json_encode(['page_refs' => []]));

        $url = '/content/other.ru/www/general/' . self::HASH . '.png';
        $json = json_encode([['type' => 'img', 'content' => $url, 'alt' => 'X']]);

        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => (string) $json],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(0, $result->data['content_refs_updated']);

        $meta = json_decode((string) file_get_contents($foreignMeta), true);
        self::assertIsArray($meta);
        self::assertSame([], $meta['page_refs']);
    }

    public function testWriteToleratesMissingMeta(): void
    {
        $url = '/content/damoony.ru/www/general/ffffffffffffffff.png';
        $json = json_encode([['type' => 'img', 'content' => $url, 'alt' => 'X']]);

        $result = $this->pageWrite()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about', 'json' => (string) $json],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(0, $result->data['content_refs_updated']);
    }
}
