<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Cli;

use Damoony\Cli\Context;
use Damoony\Cli\Registry;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;
use PHPUnit\Framework\TestCase;

/**
 * Общая инфраструктура CLI-тестов: временный корень проекта, контекст
 * выполнения и фабрики конфига. Наследники описывают только свою фикстуру.
 */
abstract class CliCommandsTestSupport extends TestCase
{
    protected string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/' . $this->rootPrefix() . '_' . bin2hex(random_bytes(6));
        mkdir($this->root . '/config', 0o775, true);
        $this->prepareFixtures();
    }

    protected function tearDown(): void
    {
        $this->rrmdir($this->root);
    }

    abstract protected function rootPrefix(): string;

    abstract protected function prepareFixtures(): void;

    protected function site(): SiteConfig
    {
        return SiteConfig::fromFile(Registry::configPath($this->root));
    }

    protected function writer(): SiteConfigWriter
    {
        return new SiteConfigWriter(Registry::configPath($this->root));
    }

    protected function context(): Context
    {
        return new Context(static function (string $m, bool $ok = true, string $d = ''): void {
        });
    }

    protected function dryRunContext(): Context
    {
        return new Context(static function (string $m, bool $ok = true, string $d = ''): void {
        }, false, true);
    }

    protected function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
