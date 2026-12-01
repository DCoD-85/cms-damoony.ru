<?php

declare(strict_types=1);

namespace Damoony\UI;

/**
 * Любой узел дерева: элемент, ветка, текст, фрагмент.
 */
interface Node
{
    public function release(): string;
}
