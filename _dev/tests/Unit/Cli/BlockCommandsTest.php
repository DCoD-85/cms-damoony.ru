<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use PHPUnit\Framework\TestCase;

final class BlockCommandsTest extends TestCase
{
    use BlockCommandsFixtures;

    public function testListReportsBlocks(): void
    {
        $result = $this->blockList()->run(['domain' => 'damoony.ru'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertCount(1, $result->data['rows']);
        self::assertSame('center', $result->data['rows'][0]['name']);
        self::assertSame('mixed', $result->data['rows'][0]['type']);
        self::assertTrue($result->data['rows'][0]['enabled']);
        self::assertFalse($result->data['rows'][0]['has_editor']);
    }

    public function testNewCreatesRegionBlock(): void
    {
        $result = $this->blockNew()->run(['domain' => 'damoony.ru', 'name' => 'top'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertFileExists($this->blocksDir . '/top/top.php');
        self::assertFileExists($this->blocksDir . '/top/top.rules.json');
        self::assertFileExists($this->blocksDir . '/top/top.editor.json');

        $php = (string) file_get_contents($this->blocksDir . '/top/top.php');
        self::assertStringContainsString('final class blocksglobal_top implements RegionInterface', $php);
        self::assertStringContainsString('namespace damoony_ru;', $php);
    }

    public function testNewCreatesScriptBlock(): void
    {
        $result = $this->blockNew()->run(['domain' => 'damoony.ru', 'name' => 'logic', 'type' => 'script'], $this->context());

        self::assertTrue($result->ok, implode('; ', $result->errors));
        $php = (string) file_get_contents($this->blocksDir . '/logic/logic.php');
        self::assertStringContainsString('blocksglobal_logic_logic', $php);
    }

    public function testNewRejectsInvalidType(): void
    {
        $result = $this->blockNew()->run(['domain' => 'damoony.ru', 'name' => 'x', 'type' => 'weird'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('Некорректный тип', $result->errors[0]);
    }

    public function testNewRejectsExistingBlock(): void
    {
        $result = $this->blockNew()->run(['domain' => 'damoony.ru', 'name' => 'center'], $this->context());

        self::assertFalse($result->ok);
        self::assertSame(['Блок уже существует'], $result->errors);
    }

    public function testWriteCompilesJsonToPhp(): void
    {
        $json = json_encode([['type' => 'h1', 'content' => 'Заголовок блока']]);

        $result = $this->blockWrite()->run(
            ['domain' => 'damoony.ru', 'name' => 'center', 'json' => (string) $json],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertSame(1, $result->data['blocks']);

        $php = (string) file_get_contents($this->blocksDir . '/center/center.php');
        self::assertStringContainsString('Заголовок блока', $php);
        self::assertStringContainsString('final class blocksglobal_center', $php);
    }

    public function testWriteRejectsMissingBlock(): void
    {
        $result = $this->blockWrite()->run(
            ['domain' => 'damoony.ru', 'name' => 'ghost', 'json' => '[]'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertSame(['Блок не найден'], $result->errors);
    }

    public function testWriteRejectsBrokenJson(): void
    {
        $result = $this->blockWrite()->run(
            ['domain' => 'damoony.ru', 'name' => 'center', 'json' => '{broken'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('Некорректный JSON', $result->errors[0]);
    }

    public function testRemoveRequiresForce(): void
    {
        $result = $this->blockRemove()->run(['domain' => 'damoony.ru', 'name' => 'center'], $this->context());

        self::assertFalse($result->ok);
        self::assertStringContainsString('--force', $result->errors[0]);
    }

    public function testRemoveQuarantinesBlock(): void
    {
        $result = $this->blockRemove()->run(
            ['domain' => 'damoony.ru', 'name' => 'center', 'force' => '1'],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertDirectoryDoesNotExist($this->blocksDir . '/center');
        self::assertNotEmpty(glob($this->blocksDir . '/center_trash_*') ?: []);
    }

    public function testRemoveMissingBlockIsHarmless(): void
    {
        $result = $this->blockRemove()->run(
            ['domain' => 'damoony.ru', 'name' => 'ghost', 'force' => '1'],
            $this->context(),
        );

        self::assertTrue($result->ok);
        self::assertCount(1, $result->warnings);
    }
}
