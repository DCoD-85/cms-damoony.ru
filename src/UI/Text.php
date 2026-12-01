<?php

declare(strict_types=1);

namespace Damoony\UI;

final class Text implements Node
{
    public function __construct(
        private readonly string $value,
        private readonly bool $raw = false,
    ) {
    }

    public static function escaped(string $value): self
    {
        return new self($value, false);
    }

    public static function raw(string $value): self
    {
        return new self($value, true);
    }

    public function append(Node|string $child): self
    {
        throw new \LogicException('Cannot append to text');
    }

    public function prepend(Node|string $child): self
    {
        throw new \LogicException('Cannot prepend to text');
    }

    public function release(): string
    {
        if ($this->raw) {
            return $this->value;
        }

        return htmlspecialchars($this->value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
