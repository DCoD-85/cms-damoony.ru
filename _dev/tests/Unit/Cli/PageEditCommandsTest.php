<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\UI\Page\PageRules;

final class PageEditCommandsTest extends PageEditCommandsTestCase
{
    public function testNewCreatesPageFiles(): void
    {
        $result = $this->pageNew()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'contacts'],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));

        $dir = $this->root . '/app/damoony.ru/www/algoritm/contacts';
        self::assertFileExists($dir . '/algoritm_contacts.php');
        self::assertFileExists($dir . '/algoritm_contacts.rules.json');
        self::assertFileExists($dir . '/algoritm_contacts.editor.json');

        $php = (string) file_get_contents($dir . '/algoritm_contacts.php');
        self::assertStringContainsString('namespace damoony_ru\www;', $php);
        self::assertStringContainsString('final class algoritm_contacts', $php);

        $parentRules = PageRules::load($this->root . '/app/damoony.ru/www/algoritm/algoritm.rules.json');
        self::assertArrayHasKey('contacts', $parentRules['available']);
    }

    public function testNewNestedPage(): void
    {
        $result = $this->pageNew()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'team', 'parent' => 'about'],
            $this->context(),
        );

        self::assertTrue($result->ok, implode('; ', $result->errors));
        self::assertFileExists($this->root . '/app/damoony.ru/www/algoritm/about/team/algoritm_about_team.php');

        $php = (string) file_get_contents($this->root . '/app/damoony.ru/www/algoritm/about/team/algoritm_about_team.php');
        self::assertStringContainsString('final class algoritm_about_team', $php);
    }

    public function testNewRejectsRootPage(): void
    {
        $result = $this->pageNew()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => '__root__'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('не создаёт корневую страницу', $result->errors[0]);
    }

    public function testNewRejectsExistingPage(): void
    {
        $result = $this->pageNew()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'about'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertSame(['Страница уже существует'], $result->errors);
    }

    public function testNewRejectsMissingParent(): void
    {
        $result = $this->pageNew()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'team', 'parent' => 'ghost'],
            $this->context(),
        );

        self::assertFalse($result->ok);
        self::assertStringContainsString('Родительская', $result->errors[0]);
    }

    public function testNewDryRunCreatesNothing(): void
    {
        $result = $this->pageNew()->run(
            ['domain' => 'damoony.ru', 'allias' => 'www', 'name' => 'contacts'],
            $this->dryRunContext(),
        );

        self::assertTrue($result->ok);
        self::assertTrue($result->data['dry_run']);
        self::assertDirectoryDoesNotExist($this->root . '/app/damoony.ru/www/algoritm/contacts');
    }
}
