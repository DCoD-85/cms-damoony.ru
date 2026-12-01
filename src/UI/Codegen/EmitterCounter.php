<?php

declare(strict_types=1);

namespace Damoony\UI\Codegen;

/**
 * Счётчик переменных $elN при генерации кода блоков.
 */
final class EmitterCounter
{
    public int $value = 0;

    public function next(): string
    {
        return '$el' . (++$this->value);
    }
}
