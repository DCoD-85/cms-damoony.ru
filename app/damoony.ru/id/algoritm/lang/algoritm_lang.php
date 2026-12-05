<?php

declare(strict_types=1);

namespace damoony_ru\id;

use Damoony\UI\Builder;
use Damoony\UI\Page\Page;
use Damoony\UI\Node;

final class algoritm_lang extends Page
{
    protected function content(): Node|null
    {
        $this->useScheme('id');

        return Builder::div('dt_page')->append(
            Builder::h(1)->content('Damoony ID'),
        );
    }
}
