<?php

declare(strict_types=1);

namespace Damoony\UI;

class Element implements Node
{
    /** @var list<Node|string> */
    private array $children = [];

    private ?Element $parent = null;

    private readonly Attrs $attrs;

    public function __construct(
        private readonly string $tag,
        private readonly bool $selfClosing = false,
    ) {
        $this->attrs = new Attrs();
    }

    public function tag(): string
    {
        return $this->tag;
    }

    public function attrs(): Attrs
    {
        return $this->attrs;
    }

    /** @return list<Node|string> */
    public function children(): array
    {
        return $this->children;
    }

    public function append(Node|string $child): self
    {
        $this->assertAccepts($child);
        if ($child instanceof Element) {
            $child->parent = $this;
        }
        $this->children[] = $child;
        return $this;
    }

    public function prepend(Node|string $child): self
    {
        $this->assertAccepts($child);
        if ($child instanceof Element) {
            $child->parent = $this;
        }
        array_unshift($this->children, $child);
        return $this;
    }

    /**
     * Правило вставки: что можно вложить в этот элемент.
     *
     * Переопределяется компонентами (table/tr/td и т.п.); по умолчанию — всё.
     */
    protected function accepts(Node|string $child): bool
    {
        return true;
    }

    private function assertAccepts(Node|string $child): void
    {
        if ($this->accepts($child)) {
            return;
        }

        $class = $this->attrs()->classes() === [] ? '' : ' class="' . implode(' ', $this->attrs()->classes()) . '"';

        throw new \InvalidArgumentException(sprintf(
            'В <%s%s> нельзя вставлять %s',
            $this->tag,
            $class,
            $this->describe($child),
        ));
    }

    private function describe(Node|string $child): string
    {
        if (is_string($child)) {
            return 'текст';
        }
        if ($child instanceof self) {
            $class = $child->attrs()->classes() === [] ? '' : ' class="' . implode(' ', $child->attrs()->classes()) . '"';

            return '<' . $child->tag() . $class . '>';
        }

        return $child::class;
    }

    public function parent(): ?Element
    {
        return $this->parent;
    }

    public function clear(): self
    {
        foreach ($this->children as $child) {
            if ($child instanceof Element) {
                $child->parent = null;
            }
        }
        $this->children = [];
        return $this;
    }

    public function content(string $text): self
    {
        $this->assertAccepts($text);
        $this->children[] = $text;
        return $this;
    }

    public function release(): string
    {
        $open = '<' . $this->tag . $this->attrs->release();

        if ($this->selfClosing) {
            return $open . ' />';
        }

        $open .= '>';

        $inner = '';
        foreach ($this->children as $child) {
            $inner .= $child instanceof Node ? $child->release() : $this->esc((string) $child);
        }

        return $open . $inner . '</' . $this->tag . '>';
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $tag = (string) ($data['tag'] ?? 'div');
        $el = new self($tag, (bool) ($data['selfClosing'] ?? false));

        if (!empty($data['class'])) {
            $el->attrs()->classAdd((string) $data['class']);
        }
        if (!empty($data['attrs']) && is_array($data['attrs'])) {
            foreach ($data['attrs'] as $k => $v) {
                if (is_string($k) && is_string($v)) {
                    $el->attrs()->add($k, $v);
                }
            }
        }

        if (isset($data['slot'])) {
            $el->append(new Slot((string) $data['slot']));
        }

        if (isset($data['content']) && is_string($data['content'])) {
            $el->content($data['content']);
        }

        if (!empty($data['children']) && is_array($data['children'])) {
            foreach ($data['children'] as $child) {
                if (is_array($child)) {
                    $el->append(self::fromArray($child));
                } elseif (is_string($child)) {
                    $el->content($child);
                }
            }
        }

        return $el;
    }

    /**
     * @return list<Slot>
     */
    public function findSlots(): array
    {
        $slots = [];
        foreach ($this->children as $child) {
            if ($child instanceof Slot) {
                $slots[] = $child;
            } elseif ($child instanceof Element) {
                $slots = array_merge($slots, $child->findSlots());
            }
        }
        return $slots;
    }

    public function replaceChild(Node $old, Node $new): self
    {
        $newChildren = [];
        foreach ($this->children as $child) {
            if ($child === $old) {
                if ($child instanceof Element) {
                    $child->parent = null;
                }
                if ($new instanceof Element) {
                    $new->parent = $this;
                }
                $newChildren[] = $new;
            } else {
                $newChildren[] = $child;
            }
        }
        $this->children = $newChildren;
        return $this;
    }
}
