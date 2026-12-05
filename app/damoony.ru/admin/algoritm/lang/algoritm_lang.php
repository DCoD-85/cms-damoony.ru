<?php

declare(strict_types=1);

namespace damoony_ru\admin;

use Damoony\Core\App\IdRedirect;
use Damoony\Core\Http\Response;
use Damoony\Data\Admin\DomainAdminService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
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
        $db = $this->context->service('db');
        if (!$db instanceof Connection) {
            return Response::text('500 Database is not configured', 500);
        }

        $admins = new DomainAdminService($db);
        $role = $admins->role((int) ($user['id'] ?? 0));
        if ($role === null) {
            return Response::text('403 Forbidden: domain admin only', 403);
        }

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content('Админка домена'));
        $wrap->append(Builder::p()->content('Домен: ' . $this->context->domain->real));
        $wrap->append(Builder::p()->content('Пользователь: ' . (string) ($user['login'] ?? '') . ' (' . $role . ')'));
        $wrap->append(Builder::p()->append(
            Builder::a('/' . $lang . '/projects/')->content('Проекты и алиасы'),
        ));
        $wrap->append(Builder::p()->append(
            Builder::a('/' . $lang . '/settings/')->content('Настройки политики'),
        ));

        return $wrap;
    }
}
