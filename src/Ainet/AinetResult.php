<?php

declare(strict_types=1);

namespace Damoony\Ainet;

/**
 * Единый формат ошибки публичного API AINET.
 */
final class AinetResult
{
    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public static function error(string $message, string $hint = '', array $context = []): array
    {
        return ['ok' => false, 'error' => $message, 'hint' => $hint, 'context' => $context];
    }
}
