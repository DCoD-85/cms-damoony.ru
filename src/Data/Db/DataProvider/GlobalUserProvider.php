<?php

declare(strict_types=1);

namespace Damoony\Data\Db\DataProvider;

/**
 * Пользователи домена: всегда таблица users без префикса алиаса.
 */
final class GlobalUserProvider extends UserProvider
{
    protected function isGlobal(): bool
    {
        return true;
    }
}
