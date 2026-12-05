<?php

declare(strict_types=1);

namespace damoony_ru\www;

use Damoony\Core\App\IdRedirect;
use Damoony\Core\Http\Response;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_registration extends Page
{
    protected function content(): Node|Response|null
    {
        return IdRedirect::to($this->context, '/registration/', true);
    }
}
