<?php

declare(strict_types=1);

namespace damoony_ru\developer;

use Damoony\UI\Page\Page;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Text;
use Damoony\UI\UrlSanitizer;
use Damoony\Core\Http\Response;

final class algoritm_lang_policy_accept extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        // GET → 404: страница только для POST-обработки формы.
        if (!$this->isPost()) {
            return Response::notFound();
        }

        // CSRF уже проверен глобально в PageHandler для всех POST.

        \Damoony\Core\App\PolicyCookie::set($this->context);

        // Open-redirect guard: из Referer берём только path (CWE-601).
        $lang = $this->context->domain->language;
        $target = '/' . $lang . '/policy/';

        $referer = $this->context->request->header('Referer') ?? '';
        if ($referer !== '') {
            $path = parse_url($referer, PHP_URL_PATH);
            if (is_string($path) && $path !== '' && str_starts_with($path, '/')) {
                $target = $path;
            }
        }

        return Response::redirect($target, 302);
    }
}
