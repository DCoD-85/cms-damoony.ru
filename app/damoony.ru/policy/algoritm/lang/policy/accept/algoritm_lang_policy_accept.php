<?php

declare(strict_types=1);

namespace damoony_ru\policy;

use Damoony\Core\Http\Response;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_policy_accept extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        if (!$this->isPost()) {
            return Response::notFound();
        }
        $this->setPolicyCookie();
        $lang = $this->context->domain->language;

        return Response::redirect('/' . $lang . '/policy/', 302);
    }

    private function setPolicyCookie(): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie('damoony_policy', 'accepted', [
            'expires' => time() + 86400 * 365,
            'path' => '/',
            'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}
