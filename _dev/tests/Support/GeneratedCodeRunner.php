<?php

declare(strict_types=1);

namespace Damoony\Tests\Support;

use Damoony\Core\Domain\DomainContext;
use Damoony\Core\Http\Request;
use Damoony\UI\Element;
use Damoony\UI\Page\Page;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;
use Damoony\UI\Region\RegionRegistry;
use RuntimeException;

/**
 * Загружает сгенерированный PHP-код и возвращает реальный Node.
 */
final class GeneratedCodeRunner
{
    /**
     * @return array{0: Element, 1: string}
     */
    public static function page(string $php, string $fqcn): array
    {
        self::load($php);

        if (!class_exists($fqcn, false)) {
            throw new RuntimeException('Сгенерированный класс страницы не найден: ' . $fqcn);
        }

        $page = new $fqcn(self::context(), new RegionRegistry());
        if (!$page instanceof Page) {
            throw new RuntimeException('Сгенерированный класс не является Page: ' . $fqcn);
        }

        $result = $page->default();
        if (!$result instanceof Element) {
            throw new RuntimeException('Страница вернула не Element');
        }

        return [$result, $result->release()];
    }

    /**
     * @return array{0: Element, 1: string}
     */
    public static function block(string $php, string $fqcn): array
    {
        self::load($php);

        if (!class_exists($fqcn, false)) {
            throw new RuntimeException('Сгенерированный класс блока не найден: ' . $fqcn);
        }

        $block = new $fqcn();
        if (!$block instanceof RegionInterface) {
            throw new RuntimeException('Сгенерированный класс не является RegionInterface: ' . $fqcn);
        }

        $node = $block->render(self::context());
        if (!$node instanceof Element) {
            throw new RuntimeException('Блок вернул не Element');
        }

        return [$node, $node->release()];
    }

    public static function context(): RegionContext
    {
        return new RegionContext(
            new Request('GET', '/'),
            new DomainContext('example.ru', 'example.ru', 'www', 'default', 'ru-RU', true),
        );
    }

    private static function load(string $php): void
    {
        $file = tempnam(sys_get_temp_dir(), 'damoony_gen_');
        if ($file === false) {
            throw new RuntimeException('Не удалось создать временный файл');
        }

        file_put_contents($file, $php);
        try {
            require $file;
        } finally {
            @unlink($file);
        }
    }
}
