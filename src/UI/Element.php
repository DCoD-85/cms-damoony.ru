<?php

declare(strict_types=1);

namespace Damoony\UI;

/**
 * Ветка дерева: один тег, атрибуты, дети и необязательная обёртка-шелл.
 *
 * Обёртка вшита в элемент: release() отдаёт wrapper(element(children)),
 * append() всегда добавляет детей в element, а не в обёртку.
 */
class Element implements Node
{
    /** HTML void-элементы: детей иметь не могут. */
    private const VOID = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input',
        'link', 'meta', 'param', 'source', 'track', 'wbr',
    ];

    /** @var list<Node|string> */
    private array $children = [];

    private ?Element $parent = null;

    private ?Element $wrapper = null;

    private readonly Attrs $attrs;

    private readonly bool $selfClosing;

    /** Обёртка-шелл: только тег и атрибуты, без детей. */
    private bool $shell = false;

    /**
     * @param array<string, string>|bool $attrs массив атрибутов или legacy-флаг selfClosing
     */
    public function __construct(
        private readonly string $tag,
        array|bool $attrs = [],
        ?Element $wrapper = null,
    ) {
        $this->selfClosing = is_bool($attrs) && $attrs;
        $this->attrs = new Attrs(is_array($attrs) ? $attrs : []);

        if ($wrapper !== null) {
            $this->wrapWith($wrapper);
        }
    }

    public function tag(): string
    {
        return $this->tag;
    }

    public function attrs(): Attrs
    {
        return $this->attrs;
    }

    public function wrapper(): ?Element
    {
        return $this->wrapper;
    }

    public function wrapWith(Element $wrapper): self
    {
        if ($wrapper === $this) {
            throw new \InvalidArgumentException('Элемент не может быть обёрткой сам себе');
        }
        if ($wrapper->isVoid()) {
            throw new \InvalidArgumentException('Void-элемент не может быть обёрткой');
        }
        if ($wrapper->children() !== [] || $wrapper->wrapper() !== null) {
            throw new \InvalidArgumentException('Обёртка должна быть пустым шеллом (тег + атрибуты)');
        }

        $wrapper->shell = true;
        $this->wrapper = $wrapper;

        return $this;
    }

    public function isVoid(): bool
    {
        return $this->selfClosing || in_array($this->tag, self::VOID, true);
    }

    /** @return list<Node|string> */
    public function children(): array
    {
        return $this->children;
    }

    public function append(Node|string ...$children): static
    {
        $this->assertContainer();

        foreach ($children as $child) {
            if ($child instanceof Element) {
                $child->parent = $this;
            }
            $this->children[] = $child;
        }

        return $this;
    }

    public function prepend(Node|string ...$children): static
    {
        $this->assertContainer();

        foreach (array_reverse($children) as $child) {
            if ($child instanceof Element) {
                $child->parent = $this;
            }
            array_unshift($this->children, $child);
        }

        return $this;
    }

    public function content(string $text): static
    {
        return $this->append($text);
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

    public function release(): string
    {
        $html = $this->openTag();

        if (!$this->isVoid()) {
            foreach ($this->children as $child) {
                $html .= $child instanceof Node
                    ? $child->release()
                    : $this->esc((string) $child);
            }
            $html .= $this->closeTag();
        }

        if ($this->wrapper !== null) {
            $html = $this->wrapper->openTag() . $html . $this->wrapper->closeTag();
        }

        return $html;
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

    /** @return list<Slot> */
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
        foreach ($this->children as $index => $child) {
            if ($child === $old) {
                if ($child instanceof Element) {
                    $child->parent = null;
                }
                if ($new instanceof Element) {
                    $new->parent = $this;
                }
                $this->children[$index] = $new;
                break;
            }
        }

        return $this;
    }

    private function assertContainer(): void
    {
        if ($this->isVoid()) {
            throw new \LogicException("<{$this->tag}> — void-элемент, детей быть не может");
        }
        if ($this->shell) {
            throw new \LogicException('Обёртка — шелл: дети добавляются в элемент, а не в обёртку');
        }
    }

    private function openTag(): string
    {
        $open = '<' . $this->tag . $this->attrs->release();

        return $this->isVoid() ? $open . ' />' : $open . '>';
    }

    private function closeTag(): string
    {
        return '</' . $this->tag . '>';
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
