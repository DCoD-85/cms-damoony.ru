<?php

declare(strict_types=1);

namespace Damoony\UI;

use Damoony\Core\Env;

final class Slot implements Node
{
    public function __construct(private readonly string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function release(): string
    {
        // В dev — видимый маркер (баг схемы: слот не заменён регионом).
        // В prod — пусто (пользователь не должен видеть служебные комментарии).
        if (Env::fromServer()->isDev()) {
            return '<!-- UNRESOLVED SLOT: ' . htmlspecialchars($this->name, ENT_QUOTES) . ' -->';
        }

        return '';
    }
}
