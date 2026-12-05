<?php

declare(strict_types=1);

namespace damoony_ru\id;

use Damoony\Core\Http\Response;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\Data\Db\DataProvider\GlobalUserProvider;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_security extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            return Response::redirect('/' . $lang . '/login/?return=' . rawurlencode('/' . $lang . '/security/'));
        }

        $error = null;
        $success = false;
        $user = $auth->user();
        $db = $this->context->service('db');

        if ($this->isPost() && $db instanceof Connection && is_array($user)) {
            $current = (string) $this->context->request->post('current_password');
            $password = (string) $this->context->request->post('password');
            $password2 = (string) $this->context->request->post('password2');

            $provider = new GlobalUserProvider($db, '', $this->context->domain->real, 'www');
            $row = $provider->by_id((int) ($user['id'] ?? 0));

            if ($row === [] || !password_verify($current, (string) $row['password_hash'])) {
                $error = $this->context->lang('security.error_current');
            } elseif (strlen($password) < 8) {
                $error = $this->context->lang('security.error_length');
            } elseif ($password !== $password2) {
                $error = $this->context->lang('security.error_match');
            } else {
                $provider->update((string) $row['login'], [
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $success = true;
            }
        }

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content($this->context->lang('security.title')));
        $wrap->append(Builder::p()->content($this->context->lang('security.intro')));

        if ($success) {
            $wrap->append(Builder::p('auth-success')->content($this->context->lang('security.success')));

            return $wrap;
        }
        if ($error !== null) {
            $wrap->append(Builder::p('auth-error')->content($error));
        }

        $form = Builder::form();
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $lang . '/security/');
        $form->wrapper()->attrs()->classAdd('auth-form');

        $table = Builder::el('table', ['class' => 'ui-form-table']);
        $tbody = Builder::tbody();
        foreach (['current_password', 'password', 'password2'] as $name) {
            $input = Builder::password($name);
            $input->attrs()->add('autocomplete', $name === 'current_password' ? 'current-password' : 'new-password');
            $input->attrs()->add('required', 'required');
            $tbody->append(Builder::tr()->append(
                Builder::th(Builder::label($this->context->lang('security.' . $name), $name)),
                Builder::td($input),
            ));
        }
        $tbody->append(Builder::tr()->append(
            Builder::th(),
            Builder::td(Builder::button($this->context->lang('security.submit'))),
        ));
        $table->append($tbody);
        $form->append($table);
        $wrap->append($form);

        return $wrap;
    }
}
