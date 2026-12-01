<?php

declare(strict_types=1);

namespace Damoony\UI\Codegen;

use Damoony\UI\UrlSanitizer;

/**
 * Генерация кода для form/label/input/textarea/select.
 */
final class FormFieldEmitter
{
    public function __construct(private readonly EmitterCounter $counter)
    {
    }

    /**
     * @param array<string, mixed> $block
     * @param callable(list<array<string, mixed>>, string, string, int): string $renderChildren
     */
    public function emit(
        array $block,
        string $type,
        string $content,
        string $parentVar,
        string $var,
        string $contextVar,
        string $pad,
        string $attrs,
        int $indent,
        callable $renderChildren,
    ): string {
        return match ($type) {
            'form' => $this->form($block, $parentVar, $var, $contextVar, $pad, $attrs, $indent, $renderChildren),
            'label' => $this->label($block, $content, $parentVar, $var, $pad, $attrs),
            'input' => $this->input($block, $parentVar, $var, $pad, $attrs),
            'textarea' => $this->textarea($block, $content, $parentVar, $var, $pad, $attrs),
            'select' => $this->select($block, $parentVar, $var, $pad, $attrs),
            default => '',
        };
    }

    /**
     * @param array<string, mixed> $block
     * @param callable(list<array<string, mixed>>, string, string, int): string $renderChildren
     */
    private function form(
        array $block,
        string $parentVar,
        string $var,
        string $contextVar,
        string $pad,
        string $attrs,
        int $indent,
        callable $renderChildren,
    ): string {
        $action = $block['action'] ?? '#';
        $method = strtoupper((string) ($block['method'] ?? 'POST'));
        $children = $block['children'] ?? [];

        $code = $pad . $var . " = new Form();\n";
        $code .= $pad . $var . '->action(' . var_export(UrlSanitizer::forHref($action), true) . ");\n";
        $code .= $pad . $var . '->method(' . var_export($method, true) . ");\n";
        $code .= $attrs;

        if ($method === 'POST') {
            $csrfVar = $this->counter->next();
            $code .= $pad . $csrfVar . " = new Input('hidden', '_csrf', '');\n";
            $code .= $pad . $csrfVar . "->attrs()->add('value', " . $contextVar . "->service('csrf')->token());\n";
            $code .= $pad . $var . '->append(' . $csrfVar . ");\n";
        }

        if (is_array($children) && $children !== []) {
            /** @var list<array<string, mixed>> $children */
            $code .= $renderChildren($children, $var, $contextVar, $indent);
        }
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function label(array $block, string $content, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $for = $block['for'] ?? '';

        $code = $pad . $var . " = new Label();\n";
        if ($for !== '') {
            $code .= $pad . $var . '->attrs()->add(\'for\', ' . var_export($for, true) . ");\n";
        }
        $code .= $attrs;
        $code .= $pad . $var . '->content(strip_tags(' . var_export($content, true) . ", '<a><strong>'));\n";
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function input(array $block, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $inputType = $block['input_type'] ?? 'text';
        $name = $block['name'] ?? '';
        $value = $block['value'] ?? '';
        $placeholder = $block['placeholder'] ?? '';
        $required = $block['required'] ?? false;

        $code = $pad . $var . ' = new Input(' . var_export($inputType, true) . ', ' . var_export($name, true) . ', ' . var_export($value, true) . ");\n";
        if ($placeholder !== '') {
            $code .= $pad . $var . '->attrs()->add(\'placeholder\', ' . var_export($placeholder, true) . ");\n";
        }
        if ($required) {
            $code .= $pad . $var . "->attrs()->add('required', 'required');\n";
        }
        $code .= $attrs;
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function textarea(array $block, string $content, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $name = $block['name'] ?? '';
        $rows = (int) ($block['rows'] ?? 3);
        $placeholder = $block['placeholder'] ?? '';
        $required = $block['required'] ?? false;

        $code = $pad . $var . " = new Textarea();\n";
        if ($name !== '') {
            $code .= $pad . $var . '->attrs()->add(\'name\', ' . var_export($name, true) . ");\n";
        }
        $code .= $pad . $var . '->attrs()->add(\'rows\', ' . var_export((string) $rows, true) . ");\n";
        if ($placeholder !== '') {
            $code .= $pad . $var . '->attrs()->add(\'placeholder\', ' . var_export($placeholder, true) . ");\n";
        }
        if ($required) {
            $code .= $pad . $var . "->attrs()->add('required', 'required');\n";
        }
        $code .= $attrs;
        $code .= $pad . $var . '->content(strip_tags(' . var_export($content, true) . ", '<a><strong>'));\n";
        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }

    /**
     * @param array<string, mixed> $block
     */
    private function select(array $block, string $parentVar, string $var, string $pad, string $attrs): string
    {
        $name = $block['name'] ?? '';
        $options = $block['options'] ?? [];
        $required = $block['required'] ?? false;

        $code = $pad . $var . " = new Select();\n";
        if ($name !== '') {
            $code .= $pad . $var . '->attrs()->add(\'name\', ' . var_export($name, true) . ");\n";
        }
        if ($required) {
            $code .= $pad . $var . "->attrs()->add('required', 'required');\n";
        }
        $code .= $attrs;

        foreach ((array) $options as $opt) {
            if (is_array($opt) && isset($opt['value'], $opt['label'])) {
                $optVar = $this->counter->next();
                $code .= $pad . $optVar . " = new Option();\n";
                $code .= $pad . $optVar . '->attrs()->add(\'value\', ' . var_export((string) $opt['value'], true) . ");\n";
                $code .= $pad . $optVar . '->append(Text::raw(strip_tags(' . var_export((string) $opt['label'], true) . ", '<a><strong>')));\n";
                $code .= $pad . $var . '->append(' . $optVar . ");\n";
            }
        }

        $code .= $pad . $parentVar . '->append(' . $var . ");\n\n";

        return $code;
    }
}
