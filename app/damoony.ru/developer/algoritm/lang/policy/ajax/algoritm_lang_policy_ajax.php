<?php

declare(strict_types=1);

namespace damoony_ru\developer;

use Damoony\UI\Page\Page;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Text;
use Damoony\UI\UrlSanitizer;
use Damoony\Core\Http\Response;

final class algoritm_lang_policy_ajax extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        // GET → 404: только POST-обработка.
        if (!$this->isPost()) {
            return Response::notFound();
        }

        // CSRF проверен PageHandler:81 — для AJAX невалидный CSRF → MinStruct 403.

        \Damoony\Core\App\PolicyCookie::set($this->context);

        return Response::json(['ok' => true, 'cookie_set' => true]);
    }
}
