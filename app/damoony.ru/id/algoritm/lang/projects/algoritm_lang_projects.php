<?php

declare(strict_types=1);

namespace damoony_ru\id;

use Damoony\Core\Http\Response;
use Damoony\Data\Account\AccountAliasProvider;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_projects extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            return Response::redirect('/' . $lang . '/login/?return=' . rawurlencode('/' . $lang . '/projects/'));
        }

        $user = $auth->user();
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        $db = $this->context->service('db');

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content($this->context->lang('projects.title')));
        $wrap->append(Builder::p()->content($this->context->lang('projects.intro')));

        if (!$db instanceof Connection || $userId < 1) {
            return $wrap;
        }

        $table = Builder::table(['class' => 'ui-table']);
        $table->append(Builder::thead()->append(
            Builder::tr()->append(
                Builder::th()->content($this->context->lang('projects.project')),
                Builder::th()->content($this->context->lang('projects.plan')),
                Builder::th()->content($this->context->lang('projects.status')),
                Builder::th()->content($this->context->lang('projects.until')),
            ),
        ));
        $body = Builder::tbody();

        foreach (['docs', 'developer', 'news', 'api'] as $alias) {
            $provider = new AccountAliasProvider($db, $alias . '_', $this->context->domain->real, $alias);
            $row = $provider->find($userId);
            $plan = $row === null ? '—' : (string) ($row['plan'] ?? '');
            $status = $row === null ? $this->context->lang('projects.public') : (string) ($row['status'] ?? '');
            $until = $row === null ? '' : (string) ($row['subscription_ends_at'] ?? $row['trial_ends_at'] ?? '');
            $body->append(Builder::tr()->append(
                Builder::td()->content(ucfirst($alias)),
                Builder::td()->content($plan),
                Builder::td()->content($status),
                Builder::td()->content($until),
            ));
        }

        $table->append($body);
        $wrap->append($table);

        return $wrap;
    }
}
