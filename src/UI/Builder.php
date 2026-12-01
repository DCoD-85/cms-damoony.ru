<?php

declare(strict_types=1);

namespace Damoony\UI;

use Damoony\Core\Security\Csrf;

/**
 * Единственная точка сборки UI.
 *
 * el()   — голая ветка: тег + attrs + необязательная обёртка.
 * text() — лист.
 *
 * Все фабрики идут через branch(): обёртка вшита в элемент, дети добавляются
 * в элемент. Обёртка есть только у визуальных компонентов; технические узлы
 * (hidden, option, thead/tr/td, ul/li) остаются голыми — иначе ломается HTML.
 */
final class Builder
{
    private static ?Csrf $csrf = null;

    /**
     * Включает автоматический CSRF-hidden для всех Builder::form() в запросе.
     */
    public static function withCsrf(?Csrf $csrf): void
    {
        self::$csrf = $csrf;
    }

    /**
     * @param array<string, string> $attrs
     */
    public static function el(string $tag, array $attrs = [], ?Element $wrapper = null): Element
    {
        return new Element($tag, $attrs, $wrapper);
    }

    public static function textNode(string $value, bool $raw = false): Text
    {
        return new Text($value, $raw);
    }

    // ---- структуры --------------------------------------------------------

    /**
     * @param array<string, string> $attrs
     */
    public static function form(array $attrs = [], Node|string ...$inside): Element
    {
        $form = self::branch('form', 'ui-form', $attrs, ...$inside);

        if (self::$csrf !== null) {
            $form->prepend(self::el('input', [
                'type' => 'hidden',
                'name' => self::$csrf->fieldName(),
                'value' => self::$csrf->token(),
            ]));
        }

        return $form;
    }

    /**
     * @param array<string, string> $attrs
     */
    public static function table(array $attrs = [], Node|string ...$inside): Element
    {
        return self::branch('table', 'ui-table', $attrs, ...$inside);
    }

    // ---- визуальные компоненты -------------------------------------------

    public static function button(string $text = '', string $type = 'submit', string $class = ''): Element
    {
        $attrs = ['type' => $type] + self::classAttr(self::mergeClass('ui-btn', $class));

        return self::branch('button', self::fieldWrapper($type), $attrs, ...($text === '' ? [] : [$text]));
    }

    public static function hidden(string $name, string $value = ''): Element
    {
        return self::el('input', [
            'type' => 'hidden',
            'name' => $name,
            'value' => $value,
        ]);
    }

    public static function text(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('text', $name, $value, $class);
    }

    public static function email(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('email', $name, $value, $class);
    }

    public static function password(string $name, string $value = '', string $class = ''): Element
    {
        return self::inputField('password', $name, $value, $class);
    }

    public static function checkbox(
        string $name,
        string $value = '1',
        bool $checked = false,
        string $class = '',
    ): Element {
        $attrs = ['type' => 'checkbox', 'name' => $name, 'value' => $value]
            + ($checked ? ['checked' => 'checked'] : [])
            + self::classAttr(self::mergeClass('ui-checkbox', $class));

        return self::branch('input', self::fieldWrapper('checkbox'), $attrs);
    }

    public static function select(string $name = '', string $class = ''): Element
    {
        $attrs = ($name !== '' ? ['name' => $name] : [])
            + self::classAttr(self::mergeClass('ui-select', $class));

        return self::branch('select', self::fieldWrapper('select'), $attrs);
    }

    public static function textarea(string $name = '', string $value = '', int $rows = 3, string $class = ''): Element
    {
        $attrs = ['rows' => (string) $rows]
            + ($name !== '' ? ['name' => $name] : [])
            + self::classAttr(self::mergeClass('ui-textarea', $class));

        return self::branch('textarea', self::fieldWrapper('textarea'), $attrs, ...($value === '' ? [] : [$value]));
    }

    public static function label(string $text = '', string $for = '', string $class = ''): Element
    {
        $attrs = ($for !== '' ? ['for' => $for] : [])
            + self::classAttr(self::mergeClass('ui-label', $class));

        return self::branch('label', self::fieldWrapper('label'), $attrs, ...($text === '' ? [] : [$text]));
    }

    public static function option(string $value, string $text = '', bool $selected = false): Element
    {
        $attrs = ['value' => $value] + ($selected ? ['selected' => 'selected'] : []);

        // option обязан быть прямым ребёнком select — без обёртки
        return self::branch('option', null, $attrs, ...($text === '' ? [] : [$text]));
    }

    // ---- структурные теги (без обёртки) ----------------------------------

    public static function div(string $class = ''): Element
    {
        return self::branch('div', null, self::classAttr($class));
    }

    public static function span(string $class = ''): Element
    {
        return self::branch('span', null, self::classAttr($class));
    }

    public static function p(string $class = ''): Element
    {
        return self::branch('p', null, self::classAttr($class));
    }

    /**
     * Простой элемент для текста: принимает строки и вложенные Node.
     */
    public static function plain(Node|string ...$inside): Element
    {
        return self::branch('div', null, ['class' => 'ui-plain'], ...$inside);
    }

    public static function h(int $level, string $class = ''): Element
    {
        $level = max(1, min(6, $level));

        return self::branch('h' . $level, null, self::classAttr($class));
    }

    public static function ul(string $class = ''): Element
    {
        return self::branch('ul', null, self::classAttr($class));
    }

    public static function li(string $class = ''): Element
    {
        return self::branch('li', null, self::classAttr($class));
    }

    public static function a(string $href, string $text = '', string $class = ''): Element
    {
        $attrs = ['href' => $href] + self::classAttr($class);

        return self::branch('a', null, $attrs, ...($text === '' ? [] : [$text]));
    }

    public static function img(string $src, string $alt = '', string $class = ''): Element
    {
        $attrs = ['src' => $src]
            + ($alt !== '' ? ['alt' => $alt] : [])
            + self::classAttr($class);

        return self::branch('img', null, $attrs);
    }

    public static function thead(string $class = ''): Element
    {
        return self::branch('thead', null, self::classAttr(self::mergeClass('ui-thead', $class)));
    }

    public static function tbody(string $class = ''): Element
    {
        return self::branch('tbody', null, self::classAttr(self::mergeClass('ui-tbody', $class)));
    }

    public static function tr(string $class = ''): Element
    {
        return self::branch('tr', null, self::classAttr(self::mergeClass('ui-tr', $class)));
    }

    public static function td(Node|string $content = '', string $class = ''): Element
    {
        return self::branch(
            'td',
            null,
            self::classAttr(self::mergeClass('ui-td', $class)),
            ...($content === '' ? [] : [$content]),
        );
    }

    public static function th(Node|string $content = '', string $class = ''): Element
    {
        return self::branch(
            'th',
            null,
            self::classAttr(self::mergeClass('ui-th', $class)),
            ...($content === '' ? [] : [$content]),
        );
    }

    // ---- внутреннее -------------------------------------------------------

    /**
     * Единый путь для всех фабрик: элемент + опциональная вшитая обёртка + дети.
     *
     * @param array<string, string> $attrs
     */
    private static function branch(
        string $tag,
        ?string $wrapperClass,
        array $attrs,
        Node|string ...$inside,
    ): Element {
        $el = self::el($tag, $attrs);
        if ($wrapperClass !== null) {
            $el->wrapWith(self::el('div', ['class' => $wrapperClass]));
        }

        return $inside === [] ? $el : $el->append(...$inside);
    }

    /**
     * Общий путь для текстовых input: type + name + value + ui-input.
     */
    private static function inputField(string $type, string $name, string $value, string $class): Element
    {
        $attrs = ['type' => $type, 'name' => $name]
            + ($value !== '' ? ['value' => $value] : [])
            + self::classAttr(self::mergeClass('ui-input', $class));

        return self::branch('input', self::fieldWrapper($type), $attrs);
    }

    /**
     * Обёртка поля: ui-field + тип элемента (ui-field-text, ui-field-submit).
     */
    private static function fieldWrapper(string $suffix): string
    {
        $suffix = strtolower((string) preg_replace('/[^a-z0-9_-]+/i', '-', $suffix));
        $suffix = trim($suffix, '-');

        return $suffix === '' ? 'ui-field' : 'ui-field ui-field-' . $suffix;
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
}
