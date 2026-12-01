<?php

declare(strict_types=1);

namespace Damoony\UI\Codegen;

/**
 * Генерирует PHP-код, добавляющий блоки в $parentVar.
 * Логика — в BlockEmitter / FormFieldEmitter.
 */
final class BlockCodegen
{
    /**
     * @param list<array<string, mixed>> $blocks
     */
    public static function render(array $blocks, string $parentVar, string $contextVar, int $indent = 8): string
    {
        return new BlockEmitter()->render($blocks, $parentVar, $contextVar, $indent);
    }
}
