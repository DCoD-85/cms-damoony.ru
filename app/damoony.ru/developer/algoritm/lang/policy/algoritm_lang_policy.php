<?php

declare(strict_types=1);

namespace damoony_ru\developer;

use Damoony\Core\App\PolicyUrl;
use Damoony\Core\Http\Response;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_policy extends Page
{
    protected function content(): Node|Response|null
    {
        return Response::redirect(PolicyUrl::canonical($this->context), 302);
    }
}