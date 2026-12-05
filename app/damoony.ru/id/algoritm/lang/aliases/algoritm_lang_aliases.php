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

final class algoritm_lang_aliases extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            return Response::redirect('/' . $lang . '/login/?return=' . rawurlencode('/' . $lang . '/aliases/'));
        }

        $user = $auth->user();
        $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
        $db = $this->context->service('db');

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content($this->context->lang('aliases.title')));
        $wrap->append(Builder::p()->content($this->context->lang('aliases.intro')));

        if (!$db instanceof Connection || $userId < 1) {
            return $wrap;
        }

        $table = Builder::table(['class' => 'ui-table']);
        $head = Builder::tr()->append(
            Builder::th()->content($this->context->lang('aliases.alias')),
            Builder::th()->content($this->context->lang('aliases.plan')),
            Builder::th()->content($this->context->lang('aliases.status')),
            Builder::th()->content($this->context->lang('aliases.until')),
        );
        $table->append(Builder::thead()->append($head));
        $body = Builder::tbody();

        foreach (['docs', 'persona', 'developer', 'news', 'api'] as $alias) {
            $provider = new AccountAliasProvider($db, $alias . '_', $this->context->domain->real, $alias);
            $row = $provider->find($userId);
            if ($row === null) {
                continue;
            }
            $until = (string) ($row['subscription_ends_at'] ?? $row['trial_ends_at'] ?? '');
            $body->append(Builder::tr()->append(
                Builder::td()->content($alias),
                Builder::td()->content((string) ($row['plan'] ?? '')),
                Builder::td()->content((string) ($row['status'] ?? '')),
                Builder::td()->content($until),
            ));
        }

        $table->append($body);
        $wrap->append($table);

        return $wrap;
    }
}
