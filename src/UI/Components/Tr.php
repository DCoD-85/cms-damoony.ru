<?php

declare(strict_types=1);

namespace Damoony\UI\Components;

use Damoony\UI\Element;
use Damoony\UI\Node;

final class Tr extends Element
{
    public function __construct()
    {
        parent::__construct('tr');
        $this->attrs()->classAdd('ui-tr');
    }
    public function add(Node $child): self
    {
        $this->append($child);
        return $this;
    }
    protected function accepts(Node|string $child): bool
    {
        return $child instanceof Td || $child instanceof Th;
    }
}
