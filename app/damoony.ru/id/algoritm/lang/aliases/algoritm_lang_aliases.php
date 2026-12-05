<?php

declare(strict_types=1);

namespace damoony_ru\id;

use Damoony\Core\Http\Response;
use Damoony\UI\Page\Page;

final class algoritm_lang_aliases extends Page
{
    protected function content(): Node|Response|null
    {
        $lang = $this->context->domain->language;

        return Response::redirect('/' . $lang . '/projects/');
    }
}
