<?php

declare(strict_types=1);

namespace Damoony\UI;

/**
 * Единственная точка сборки UI.
 *
 * el()   — голая ветка: тег + attrs + необязательная обёртка.
 * text() — лист.
 *
 * Все структурные фабрики (form, table) идут через branch(): элемент получает
 * вшитую обёртку, а дети добавляются в элемент, не в обёртку.
 */
final class Builder
{
    /**
     * @param array<string, string> $attrs
     */
    public static function el(string $tag, array $attrs = [], ?Element $wrapper = null): Element
    {
        return new Element($tag, $attrs, $wrapper);
    }

    public static function text(string $value, bool $raw = false): Text
    {
        return new Text($value, $raw);
    }

    // ---- структуры --------------------------------------------------------

    /**
     * @param array<string, string> $attrs
     */
    public static function form(array $attrs = [], Node|string ...$inside): Element
    {
        return self::branch('form', 'ui-form', $attrs, ...$inside);
    }

    /**
     * @param array<string, string> $attrs
     */
    public static function table(array $attrs = [], Node|string ...$inside): Element
    {
        return self::branch('table', 'ui-table', $attrs, ...$inside);
    }

    // ---- обычные теги -----------------------------------------------------

    public static function div(string $class = ''): Element
    {
        return self::el('div', self::classAttr($class));
    }

    public static function span(string $class = ''): Element
    {
        return self::el('span', self::classAttr($class));
    }

    public static function p(string $class = ''): Element
    {
        return self::el('p', self::classAttr($class));
    }

    public static function h(int $level, string $class = ''): Element
    {
        $level = max(1, min(6, $level));

        return self::el('h' . $level, self::classAttr($class));
    }

    public static function ul(string $class = ''): Element
    {
        return self::el('ul', self::classAttr($class));
    }

    public static function li(string $class = ''): Element
    {
        return self::el('li', self::classAttr($class));
    }

    public static function a(string $href, string $text = '', string $class = ''): Element
    {
        $el = self::el('a', ['href' => $href] + self::classAttr($class));

        return $text === '' ? $el : $el->append($text);
    }

    public static function img(string $src, string $alt = '', string $class = ''): Element
    {
        $attrs = ['src' => $src]
            + ($alt !== '' ? ['alt' => $alt] : [])
            + self::classAttr($class);

        return self::el('img', $attrs);
    }

    public static function thead(string $class = ''): Element
    {
        return self::el('thead', self::classAttr(self::mergeClass('ui-thead', $class)));
    }

    public static function tbody(string $class = ''): Element
    {
        return self::el('tbody', self::classAttr(self::mergeClass('ui-tbody', $class)));
    }

    public static function tr(string $class = ''): Element
    {
        return self::el('tr', self::classAttr(self::mergeClass('ui-tr', $class)));
    }

    public static function td(Node|string $content = '', string $class = ''): Element
    {
        return self::withContent(self::el('td', self::classAttr(self::mergeClass('ui-td', $class))), $content);
    }

    public static function th(Node|string $content = '', string $class = ''): Element
    {
        return self::withContent(self::el('th', self::classAttr(self::mergeClass('ui-th', $class))), $content);
    }

    // ---- контролы ---------------------------------------------------------

    /**
     * @param array<string, string> $attrs
     */
    public static function input(
        string $type = 'text',
        string $name = '',
        string $value = '',
        array $attrs = [],
    ): Element {
        $attrs = ['type' => $type]
            + ($name !== '' ? ['name' => $name] : [])
            + ($value !== '' ? ['value' => $value] : [])
            + $attrs;
        $attrs['class'] = self::mergeClass('ui-input', (string) ($attrs['class'] ?? ''));

        return self::el('input', $attrs);
    }

    public static function button(string $text = '', string $type = 'submit', string $class = ''): Element
    {
        $el = self::el('button', ['type' => $type] + self::classAttr(self::mergeClass('ui-btn', $class)));

        return $text === '' ? $el : $el->append($text);
    }

    public static function select(string $name = '', string $class = ''): Element
    {
        $attrs = ($name !== '' ? ['name' => $name] : [])
            + self::classAttr(self::mergeClass('ui-select', $class));

        return self::el('select', $attrs);
    }

    public static function option(string $value, string $text = '', bool $selected = false): Element
    {
        $attrs = ['value' => $value] + ($selected ? ['selected' => 'selected'] : []);
        $el = self::el('option', $attrs);

        return $text === '' ? $el : $el->append($text);
    }

    public static function label(string $text = '', string $for = '', string $class = ''): Element
    {
        $attrs = ($for !== '' ? ['for' => $for] : [])
            + self::classAttr(self::mergeClass('ui-label', $class));
        $el = self::el('label', $attrs);

        return $text === '' ? $el : $el->append($text);
    }

    public static function textarea(string $name = '', string $value = '', int $rows = 3, string $class = ''): Element
    {
        $attrs = ['rows' => (string) $rows]
            + ($name !== '' ? ['name' => $name] : [])
            + self::classAttr(self::mergeClass('ui-textarea', $class));
        $el = self::el('textarea', $attrs);

        return $value === '' ? $el : $el->append($value);
    }

    // ---- внутреннее -------------------------------------------------------

    /**
     * Единый путь для всех структур: элемент + вшитая обёртка + уже готовые дети.
     *
     * @param array<string, string> $attrs
     */
    private static function branch(
        string $tag,
        ?string $wrapperClass,
        array $attrs = [],
        Node|string ...$inside,
    ): Element {
        $el = self::el($tag, $attrs);

        if ($wrapperClass !== null) {
            $el->wrapWith(self::el('div', ['class' => $wrapperClass]));
        }

        return $inside === [] ? $el : $el->append(...$inside);
    }

    /**
     * @return array<string, string>
     */
    private static function classAttr(string $class): array
    {
        return $class === '' ? [] : ['class' => $class];
    }

    private static function mergeClass(string $default, string $class): string
    {
        return trim($default . ($class === '' ? '' : ' ' . $class));
    }

    private static function withContent(Element $el, Node|string $content): Element
    {
        return $content === '' ? $el : $el->append($content);
    }
}
