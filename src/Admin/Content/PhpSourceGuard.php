<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use RuntimeException;

/**
 * Проверка синтаксиса PHP-исходника, приходящего из web-редактора.
 */
final class PhpSourceGuard
{
    public function validate(string $code): void
    {
        if (!str_starts_with(ltrim($code), '<?php')) {
            throw new RuntimeException('PHP-файл должен начинаться с <?php');
        }
        try {
            $tokens = token_get_all($code, TOKEN_PARSE);
            if ($tokens === []) {
                throw new \ParseError('пустой файл');
            }
        } catch (\ParseError $e) {
            throw new RuntimeException('Ошибка синтаксиса PHP: ' . $e->getMessage());
        }
    }
}
