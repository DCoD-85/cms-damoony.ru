<?php

declare(strict_types=1);

namespace damoony_ru\policy;

use Damoony\Core\Http\Response;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_policy_ajax extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        if (!$this->isPost()) {
            return Response::notFound();
        }
        if (!headers_sent()) {
            setcookie('damoony_policy', 'accepted', [
                'expires' => time() + 86400 * 365,
                'path' => '/',
                'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        }

        return Response::json(['ok' => true, 'cookie_set' => true]);
    }
}
