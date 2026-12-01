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

    /** Обёртка-шелл: только тег и атрибуты, без детей. */
    private bool $shell = false;

    /**
     * @param array<string, string> $attrs
     */
    public function __construct(
        private readonly string $tag,
        array $attrs = [],
        ?Element $wrapper = null,
    ) {
        $this->attrs = new Attrs($attrs);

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

    public function hasWrapper(): bool
    {
        return $this->wrapper !== null;
    }

    public function withoutWrapper(): static
    {
        $this->wrapper = null;

        return $this;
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
        return in_array($this->tag, self::VOID, true);
    }

    /** @return list<Node|string> */
    public function children(): array
    {
        return $this->children;
    }

    /**
     * Первый потомок, подходящий под предикат. Сам элемент и wrapper не проверяются.
     *
     * @param callable(Element): bool $predicate
     */
    public function find(callable $predicate): ?Element
    {
        foreach ($this->children as $child) {
            if (!$child instanceof Element) {
                continue;
            }
            if ($predicate($child)) {
                return $child;
            }

            $found = $child->find($predicate);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Все потомки, подходящие под предикат.
     *
     * @param callable(Element): bool $predicate
     *
     * @return list<Element>
     */
    public function findAll(callable $predicate): array
    {
        $found = [];

        foreach ($this->children as $child) {
            if (!$child instanceof Element) {
                continue;
            }
            if ($predicate($child)) {
                $found[] = $child;
            }
            $found = array_merge($found, $child->findAll($predicate));
        }

        return $found;
    }

    public function findByTag(string $tag): ?Element
    {
        return $this->find(static fn (Element $el): bool => $el->tag() === $tag);
    }

    public function findByClass(string $class): ?Element
    {
        return $this->find(
            static fn (Element $el): bool => in_array($class, $el->attrs()->classes(), true),
        );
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
        $el = new self($tag);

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
