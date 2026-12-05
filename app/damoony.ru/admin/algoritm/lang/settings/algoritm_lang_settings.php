<?php

declare(strict_types=1);

namespace damoony_ru\admin;

use Damoony\Core\Files\Paths;
use Damoony\Core\Http\Response;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;
use Damoony\Data\Admin\DomainAdminService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_settings extends Page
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
        $admins = new DomainAdminService($db);
        if ($admins->role((int) ($user['id'] ?? 0)) === null) {
            return Response::text('403 Forbidden: domain admin only', 403);
        }

        $site = $this->context->service('site_config');
        $project = $site instanceof SiteConfig ? $site->project($this->context->domain->real) : null;
        if ($project === null) {
            return Response::notFound();
        }

        $mode = $project->policyMode;
        $scope = $project->policyCookieScope;
        $saved = false;

        if ($this->isPost()) {
            $mode = (string) ($_POST['mode'] ?? 'modal');
            $scope = (string) ($_POST['cookie_scope'] ?? 'host');
            $modes = ['banner', 'modal', 'link', 'off'];
            $scopes = ['host', 'domain'];
            if (in_array($mode, $modes, true) && in_array($scope, $scopes, true)) {
                $paths = $this->context->service('paths');
                if ($paths instanceof Paths) {
                    SiteConfigWriter::forRoot($paths->root())->setProjectValue(
                        $this->context->domain->real,
                        'policy',
                        ['mode' => $mode, 'cookie_scope' => $scope],
                    );
                    $saved = true;
                }
            }
        }

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content('Политика конфиденциальности'));
        if ($saved) {
            $wrap->append(Builder::p('dt_page_lead')->content('Настройки сохранены.'));
        }

        $form = Builder::form();
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $lang . '/settings/');
        $form->append($this->select('mode', 'Показывать', [
            'banner' => 'Баннер снизу',
            'modal' => 'Модальное окно',
            'link' => 'Только ссылка',
            'off' => 'Не показывать',
        ], $mode));
        $form->append($this->select('cookie_scope', 'Cookie', [
            'host' => 'Только текущий алиас',
            'domain' => 'Весь домен',
        ], $scope));
        $form->append(Builder::button('Сохранить', 'submit'));
        $wrap->append($form);

        return $wrap;
    }

    /** @param array<string, string> $options */
    private function select(string $name, string $label, array $options, string $value): Node
    {
        $field = Builder::div('ui-field');
        $field->append(Builder::el('label', ['for' => 'policy-' . $name])->content($label));
        $select = Builder::el('select', ['name' => $name, 'id' => 'policy-' . $name, 'class' => 'ui-select']);
        foreach ($options as $optionValue => $optionLabel) {
            $option = Builder::el('option', ['value' => $optionValue])->content($optionLabel);
            if ($optionValue === $value) {
                $option->attrs()->add('selected', 'selected');
            }
            $select->append($option);
        }
        $field->append($select);

        return $field;
    }
}
