<?php

declare(strict_types=1);

namespace damoony_ru\admin;

use Damoony\Core\App\IdRedirect;
use Damoony\Core\Http\Response;
use Damoony\Data\Auth\AuthInterface;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('www');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $return = $scheme . '://' . $this->context->domain->domain . $this->context->request->path;

            return Response::redirect(
                IdRedirect::base($this->context) . '/' . $lang . '/login/?return=' . rawurlencode($return),
            );
        }

        $user = $auth->user();
        if (($user['role'] ?? '') !== 'admin') {
            return Response::text('403 Forbidden: admin only', 403);
        }

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content('Админка домена'));
        $wrap->append(Builder::p()->content('Домен: ' . $this->context->domain->real));
        $wrap->append(Builder::p()->content('Пользователь: ' . (string) ($user['login'] ?? '')));

        return $wrap;
    }
}
