<?php

declare(strict_types=1);

namespace damoony_ru\developer;

use Damoony\Core\App\IdRedirect;
use Damoony\Core\Http\Response;
use Damoony\Core\Time\Clock;
use Damoony\Core\Time\SystemClock;
use Damoony\Data\Account\AccountAliasProvider;
use Damoony\Data\Account\AccountAliasService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang extends Page
{
    protected function content(): Node|Response|null
    {
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            return Response::redirect(IdRedirect::base($this->context) . '/' . $lang . '/login/');
        }

        $user = $auth->user();
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        $db = $this->context->service('db');

        $wrap = Builder::div('developer-box');
        $wrap->append(Builder::h(1)->content($this->context->lang('developer.title')));
        $wrap->append(Builder::p()->content(
            $this->context->lang('developer.account', ['email' => (string) ($user['email'] ?? '')]),
        ));

        if ($db instanceof Connection && $userId > 0) {
            $clock = $this->context->service('clock');
            $access = (new AccountAliasService(
                new AccountAliasProvider($db, 'developer_', $this->context->domain->real, 'developer'),
                $clock instanceof Clock ? $clock : new SystemClock(),
            ))->access($userId);

            $wrap->append(Builder::p('developer-status')->content(
                $this->context->lang('developer.plan') . ': ' . $access->state,
            ));
        }

        $wrap->append(Builder::p()->append(
            Builder::a(IdRedirect::base($this->context) . '/' . $lang . '/profile/')
                ->content($this->context->lang('profile.title')),
        ));

        return $wrap;
    }
}
