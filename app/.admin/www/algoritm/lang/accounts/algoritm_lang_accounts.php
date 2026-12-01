<?php

declare(strict_types=1);

namespace admin_server\www;

use Damoony\Admin\Page\AdminPage;
use Damoony\Admin\Policy\AdminPolicy;
use Damoony\Core\Http\Response;
use Damoony\Data\Admin\AdminAuthService;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use RuntimeException;

final class algoritm_lang_accounts extends AdminPage
{
    protected function content(): Node|Response|null
    {
        $session = $this->adminSession();
        $auth = $this->context->service('admin_auth');
        if ($session === null || !AdminPolicy::allows($session, AdminPolicy::ACCOUNTS_MANAGE) || !$auth instanceof AdminAuthService) {
            return Response::notFound();
        }

        $lang = $this->context->domain->language;
        $message = null;
        $error = null;

        if ($this->isPost() && $this->csrfValid()) {
            $op = (string) $this->context->request->post('op');

            try {
                if ($op === 'create') {
                    $auth->createAdmin(
                        (string) $this->context->request->post('login'),
                        (string) $this->context->request->post('password'),
                        (string) $this->context->request->post('role'),
                        (string) $this->context->request->post('scope'),
                    );
                    $message = 'Админ создан';
                } elseif ($op === 'reset') {
                    $auth->changePassword(
                        (int) $this->context->request->post('account_id'),
                        (string) $this->context->request->post('password'),
                    );
                    $message = 'Пароль изменён, сессии отозваны';
                }
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        $csrf = $this->csrfToken();
        $wrap = Builder::div('admin-box');
        $wrap->append(Builder::h(1)->content('Аккаунты'));

        if ($message !== null) {
            $wrap->append(Builder::p('admin-success')->content($message));
        }
        if ($error !== null) {
            $wrap->append(Builder::p('admin-error')->content($error));
        }

        $list = Builder::ul('admin-accounts');
        foreach ($auth->accounts() as $account) {
            $item = Builder::li();
            $item->append(Builder::el('strong')->content((string) $account['login']));
            $item->append(Builder::span()->content(' · ' . (string) $account['status']));

            $roles = [];
            foreach ($auth->membersFor((int) $account['id']) as $member) {
                $roles[] = (string) $member['role'] . ((string) $member['scope'] !== '' ? ':' . (string) $member['scope'] : '');
            }
            $item->append(Builder::div()->content('Роли: ' . ($roles === [] ? '—' : implode(', ', $roles))));

            $reset = Builder::form();
            $reset->wrapper()->attrs()->classAdd('admin-reset');
            $reset->attrs()->add('method', 'POST');
            $reset->attrs()->add('action', '/' . $lang . '/accounts/');
            $reset->append(Builder::input('hidden', '_csrf', $csrf));
            $reset->append(Builder::input('hidden', 'op', 'reset'));
            $reset->append(Builder::input('hidden', 'account_id', (string) $account['id']));
            $reset->append(Builder::input('password', 'password'));
            $reset->append(Builder::button('Сбросить пароль'));
            $item->append($reset);

            $list->append($item);
        }
        $wrap->append($list);

        $wrap->append(Builder::h(2)->content('Новый админ'));
        $form = Builder::form();
        $form->wrapper()->attrs()->classAdd('admin-create');
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $lang . '/accounts/');
        $form->append(Builder::input('hidden', '_csrf', $csrf));
        $form->append(Builder::input('hidden', 'op', 'create'));
        $form->append(Builder::input('text', 'login'));
        $form->append(Builder::input('password', 'password'));

        $role = Builder::select('role');
        $role->append(Builder::option('superadmin', 'superadmin'));
        $role->append(Builder::option('domainadmin', 'domainadmin'));
        $form->append($role);
        $form->append(Builder::input('text', 'scope'));
        $form->append(Builder::button('Создать'));
        $wrap->append($form);

        return $wrap;
    }
}
