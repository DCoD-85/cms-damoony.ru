<?php

declare(strict_types=1);

namespace Damoony\UI\Codegen;

use Damoony\UI\UrlSanitizer;

/**
 * Генерация PHP-кода для контентных блоков (текст, медиа, списки, контейнеры, таблицы).
 * Формы и поля — в FormFieldEmitter.
 */
final class BlockEmitter
{
    private readonly FormFieldEmitter $forms;

    public function __construct(private readonly EmitterCounter $counter = new EmitterCounter())
    {
        $this->forms = new FormFieldEmitter($counter);
    }

    /**
     * @param list<array<string, mixed>> $blocks
     */
    public function render(array $blocks, string $parentVar, string $contextVar, int $indent): string
    {
        $code = '';
        foreach ($blocks as $block) {
            $var = $this->counter->next();
            $code .= $this->renderOne($block, $parentVar, $var, $contextVar, $indent);
        }

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function renderOne(array $block, string $parentVar, string $var, string $contextVar, int $indent): string
    {
        $pad = str_repeat(' ', $indent);
        $type = (string) ($block['type'] ?? '');
        $content = (string) ($block['content'] ?? '');
        $url = (string) ($block['url'] ?? '#');
        $class = (string) ($block['class'] ?? '');
        $id = (string) ($block['id'] ?? '');
        $style = (string) ($block['style'] ?? '');
        $alt = (string) ($block['alt'] ?? 'Image');
        $items = $block['items'] ?? [];
        $children = $block['children'] ?? [];

        if ($type === 'button' && $class === '') {
            $class = 'btn';
        }

        $attrs = '';
        if ($class !== '') {
            $attrs .= $pad . $var . '->attrs()->classAdd(' . var_export($class, true) . ");\n";
        }
        if ($id !== '') {
            $attrs .= $pad . $var . "->attrs()->add('id', " . var_export($id, true) . ");\n";
        }
        if ($style !== '') {
            $attrs .= $pad . $var . '->attrs()->styleAdd(' . var_export($style, true) . ");\n";
        }

        if (in_array($type, ['form', 'label', 'input', 'textarea', 'select'], true)) {
            return $this->forms->emit(
                $block,
                $type,
                $content,
                $parentVar,
                $var,
                $contextVar,
                $pad,
                $attrs,
                $indent,
                fn (array $nested, string $parent, string $ctx, int $ind): string => $this->render($nested, $parent, $ctx, $ind),
            );
        }

        if (in_array($type, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $level = (int) substr($type, 1);
            $code = $pad . $var . ' = Builder::h(' . $level . ')->append(Text::raw(strip_tags(' . var_export($content, true) . ", '<a><strong>')));\n";
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'text' || $type === 'p') {
            $code = $pad . $var . ' = Builder::p()->append(Text::raw(strip_tags(' . var_export($content, true) . ", '<a><strong>')));\n";
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'img') {
            $code = $pad . $var . ' = Builder::img(' . var_export(UrlSanitizer::forSrc($content), true) . ', ' . var_export($alt, true) . ");\n";
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'link') {
            $code = $pad . $var . ' = Builder::a(' . var_export(UrlSanitizer::forHref($url), true) . ");\n";
            $code .= $pad . $var . '->append(Text::raw(strip_tags(' . var_export($content, true) . ", '<a><strong>')));\n";
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(Builder::p()->append(' . $var . "));\n\n";

            return $code;
        }

        if ($type === 'button') {
            $buttonType = (string) ($block['button_type'] ?? 'submit');
            if (!in_array($buttonType, ['submit', 'button', 'reset'], true)) {
                $buttonType = 'submit';
            }
            $code = $pad . $var . ' = Builder::button(' . var_export(strip_tags($content, '<a><strong>'), true) . ', ' . var_export($buttonType, true) . ");\n";
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'ul') {
            $code = $pad . $var . " = Builder::ul();\n";
            foreach ((array) $items as $item) {
                if (is_string($item)) {
                    $code .= $pad . $var . '->append(Builder::li()->append(Text::raw(strip_tags(' . var_export($item, true) . ", '<a><strong>'))));\n";
                }
            }
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'nav') {
            $code = $pad . $var . " = Builder::ul('menu');\n";
            foreach ((array) $items as $item) {
                if (is_array($item) && isset($item['url'], $item['title'])) {
                    $itemUrl = var_export(UrlSanitizer::forHref((string) $item['url']), true);
                    $itemTitle = var_export((string) $item['title'], true);
                    $linkVar = $this->counter->next();
                    $code .= $pad . $linkVar . " = Builder::a({$itemUrl}, {$itemTitle});\n";
                    $code .= $pad . $var . "->append(Builder::li()->append({$linkVar}));\n";
                }
            }
            $code .= $attrs;
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'section' || $type === 'div') {
            $tag = $type === 'section' ? 'section' : 'div';
            // section не имеет хелпера в Builder — идём через el()
            if ($tag === 'section') {
                $code = $pad . $var . " = Builder::el('section');\n";
            } else {
                $code = $pad . $var . " = Builder::div();\n";
            }
            $code .= $attrs;
            if (is_array($children) && $children !== []) {
                $code .= $this->render(array_values($children), $var, $contextVar, $indent);
            }
            $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

            return $code;
        }

        if ($type === 'table') {
            return $this->table($block, $parentVar, $var, $pad, $attrs);
        }

        return '';
    }

    /**
     * @param array<string, mixed> $block
     */
    private function table(array $block, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $headers = $block['headers'] ?? [];
        $rows = $block['rows'] ?? [];

        $code = $pad . $var . " = Builder::table();\n";
        $code .= $attrs;

        if (is_array($headers) && $headers !== []) {
            $thead = $this->counter->next();
            $code .= $pad . $thead . " = Builder::thead();\n";

            $trHead = $this->counter->next();
            $code .= $pad . $trHead . " = Builder::tr();\n";

            foreach ($headers as $h) {
                $th = $this->counter->next();
                $code .= $pad . $th . ' = Builder::th(' . var_export((string) $h, true) . ");\n";
                $code .= $pad . $trHead . '->append(' . $th . ");\n";
            }

            $code .= $pad . $thead . '->append(' . $trHead . ");\n";
            $code .= $pad . $var . '->append(' . $thead . ");\n";
        }

        if (is_array($rows) && $rows !== []) {
            $tbody = $this->counter->next();
            $code .= $pad . $tbody . " = Builder::tbody();\n";

            foreach ($rows as $row) {
                $tr = $this->counter->next();
                $code .= $pad . $tr . " = Builder::tr();\n";

                foreach ((array) $row as $cell) {
                    $td = $this->counter->next();
                    $code .= $pad . $td . " = Builder::td();\n";
                    $code .= $pad . $td . '->append(Text::raw(strip_tags(' . var_export((string) $cell, true) . ", '<a><strong>')));\n";
                    $code .= $pad . $tr . '->append(' . $td . ");\n";
                }

                $code .= $pad . $tbody . '->append(' . $tr . ");\n";
            }

            $code .= $pad . $var . '->append(' . $tbody . ");\n";
        }

        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }
}
