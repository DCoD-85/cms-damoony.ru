<?php

declare(strict_types=1);

namespace damoony_ru\admin;

use Damoony\Core\Http\Response;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Data\Admin\DomainAdminService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_projects extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('www');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        $db = $this->context->service('db');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated() || !$db instanceof Connection) {
            return Response::redirect('/' . $lang . '/');
        }

        $user = $auth->user();
        if ((new DomainAdminService($db))->role((int) ($user['id'] ?? 0)) === null) {
            return Response::text('403 Forbidden: domain admin only', 403);
        }

        $site = $this->context->service('site_config');
        $project = $site instanceof SiteConfig ? $site->project($this->context->domain->real) : null;
        if ($project === null) {
            return Response::notFound();
        }

        $wrap = Builder::div('dt_page dt_page_wide');
        $wrap->append(Builder::h(1)->content('Проекты и алиасы'));
        $wrap->append(Builder::p('dt_page_lead')->content(
            $project->key . ' · ' . $project->folder . ' · ' . $project->namespace,
        ));

        $aliases = Builder::div('ui-table');
        $table = Builder::el('table');
        $head = Builder::tr();
        foreach (['Алиас', 'Доступ', 'Trial', 'Языки', 'Статус'] as $label) {
            $head->append(Builder::th()->content($label));
        }
        $table->append(Builder::thead()->append($head));

        $body = Builder::tbody();
        foreach ($project->aliases() as $name => $alias) {
            $row = Builder::tr();
            $row->append(Builder::td()->content($name));
            $row->append(Builder::td()->content($alias->access));
            $row->append(Builder::td()->content($alias->access === 'trial' ? (string) $alias->trialDays : '—'));
            $row->append(Builder::td()->content(implode(', ', $alias->langs)));
            $row->append(Builder::td()->content($alias->available ? 'включён' : 'выключен'));
            $body->append($row);
        }
        $table->append($body);
        $aliases->append($table);
        $wrap->append($aliases);

        $wrap->append(Builder::h(2)->content('Хосты'));
        $hosts = Builder::div('ui-table');
        $hostTable = Builder::el('table');
        $hostHead = Builder::tr();
        $hostHead->append(Builder::th()->content('Хост'));
        $hostHead->append(Builder::th()->content('Доступен'));
        $hostTable->append(Builder::thead()->append($hostHead));
        $hostBody = Builder::tbody();
        foreach ($project->mirrors() as $host => $available) {
            $row = Builder::tr();
            $row->append(Builder::td()->content($host));
            $row->append(Builder::td()->content($available ? 'да' : 'нет'));
            $hostBody->append($row);
        }
        $hostTable->append($hostBody);
        $hosts->append($hostTable);
        $wrap->append($hosts);

        $wrap->append(Builder::p()->append(
            Builder::a('/' . $lang . '/settings/')->content('Настройки'),
        ));

        return $wrap;
    }
}
