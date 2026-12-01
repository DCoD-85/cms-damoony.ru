<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Commands\DomainBindCommand;
use Damoony\Cli\Commands\DomainUnbindCommand;
use Damoony\Cli\Support\Quarantine;
use Damoony\Core\Settings\SiteConfigWriter;

final class LifecycleCommandsTest extends CliCommandsTestSupport
{
    protected function rootPrefix(): string
    {
        return 'damoony_cli_lifecycle';
    }

    protected function prepareFixtures(): void
    {
        mkdir($this->root . '/app/damoony.ru/www', 0o775, true);
        mkdir($this->root . '/app/damoony.ru/blog', 0o775, true);
        mkdir($this->root . '/www/media/damoony.ru/www', 0o775, true);
        mkdir($this->root . '/www/media/damoony.ru/blog', 0o775, true);

        $writer = SiteConfigWriter::forRoot($this->root);
        $writer->ensureProject('damoony.ru', 'damoony.ru', 'damoony_ru');
        $writer->ensureMirror('damoony.ru', 'damoony.ru');
        $writer->ensureMirror('damoony.ru', 'damoony3.ru');
        $writer->ensureAlias('damoony.ru', 'www');
        $writer->ensureAlias('damoony.ru', 'blog');
    }

    public function testQuarantineInPlaceRenames(): void
    {
        $dir = $this->root . '/app/damoony.ru';
        $quarantine = new Quarantine();

        $trash = $quarantine->inPlace($dir);

        self::assertNotNull($trash);
        self::assertDirectoryDoesNotExist($dir);
        self::assertDirectoryExists($trash);
        self::assertStringContainsString('_trash_', $trash);
    }

    public function testQuarantineInPlaceIsUniqueOnCollision(): void
    {
        $dir = $this->root . '/app/damoony.ru';
        $quarantine = new Quarantine();

        $first = $quarantine->inPlace($dir);
        mkdir($dir, 0o775, true);
        $second = $quarantine->inPlace($dir);

        self::assertNotNull($first);
        self::assertNotNull($second);
        self::assertNotSame($first, $second);
    }

    public function testQuarantineInPlaceReturnsNullForMissingDir(): void
    {
        self::assertNull(new Quarantine()->inPlace($this->root . '/app/nope.ru'));
    }

    public function testQuarantineToTrashDirMovesIntoCommonTrash(): void
    {
        $trash = new Quarantine()->toTrashDir(
            $this->root . '/www/media/damoony.ru',
            $this->root . '/www/media/.trash',
            'damoony.ru',
        );

        self::assertNotNull($trash);
        self::assertStringStartsWith($this->root . '/www/media/.trash/damoony.ru_trash_', $trash);
        self::assertDirectoryDoesNotExist($this->root . '/www/media/damoony.ru');
    }

    public function testBindAddsMirror(): void
    {
        $result = $this->bind()->run(['domain' => 'extra.ru', 'real' => 'damoony.ru'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame('damoony.ru', $this->site()->folderByHost('extra.ru'));
    }

    public function testBindIsIdempotent(): void
    {
        $result = $this->bind()->run(['domain' => 'damoony3.ru', 'real' => 'damoony.ru'], $this->context());

        self::assertTrue($result->ok);
        self::assertSame([], $result->errors);
    }

    public function testBindRejectsHostOwnedByAnotherProject(): void
    {
        $this->writer()->ensureProject('other.ru', 'other.ru', 'other_ru');
        $this->writer()->ensureMirror('other.ru', 'other.ru');
        $this->writer()->ensureAlias('other.ru', 'www');

        $result = $this->bind()->run(['domain' => 'other.ru', 'real' => 'damoony.ru'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('уже принадлежит проекту other.ru', $result->errors[0]);
    }

    public function testBindRejectsSameHostAndProject(): void
    {
        $result = $this->bind()->run(['domain' => 'damoony.ru', 'real' => 'damoony.ru'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('совпадают', $result->errors[0]);
    }

    public function testUnbindRemovesMirror(): void
    {
        $result = $this->unbind()->run(['domain' => 'damoony3.ru'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertNull($this->site()->folderByHost('damoony3.ru'));
        self::assertSame('damoony.ru', $this->site()->folderByHost('damoony.ru'));
    }

    public function testUnbindRejectsPrimaryHost(): void
    {
        $result = $this->unbind()->run(['domain' => 'damoony.ru'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('основной хост', $result->errors[0]);
    }

    public function testUnbindUnknownHostIsOk(): void
    {
        $result = $this->unbind()->run(['domain' => 'nope.ru'], $this->context());

        self::assertTrue($result->ok);
        self::assertSame([], $result->steps);
        self::assertSame([], $result->data);
    }

    private function bind(): DomainBindCommand
    {
        return new DomainBindCommand($this->site(), $this->writer());
    }

    private function unbind(): DomainUnbindCommand
    {
        return new DomainUnbindCommand($this->site(), $this->writer());
    }
}
