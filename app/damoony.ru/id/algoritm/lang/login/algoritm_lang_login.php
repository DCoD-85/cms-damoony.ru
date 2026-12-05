<?php

declare(strict_types=1);

namespace damoony_ru\id;

use Damoony\Core\App\SafeReturn;
use Damoony\Core\Http\Response;use Damoony\Core\Session\NativeSession;
use Damoony\Data\Auth\AuthInterface;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;
use Damoony\UI\Response\MinStruct;

final class algoritm_lang_login extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if ($auth instanceof AuthInterface && $auth->isAuthenticated()) {
            return Response::redirect($this->target($lang));
        }

        $login = '';
        $remember = false;
        $error = null;

        if ($this->isPost()) {
            $login = (string) $this->context->request->post('login');
            $password = (string) $this->context->request->post('password');
            $remember = $this->context->request->post('remember') === '1';

            if ($auth instanceof AuthInterface && $auth->login($login, $password)) {
                if ($remember) {
                    $session = $this->context->service('session');
                    if ($session instanceof NativeSession) {
                        $session->remember(30 * 24 * 60 * 60);
                    }
                }

                $target = $this->target($lang);
                if ($this->isAjax()) {
                    $m = new MinStruct();
                    $m->ok()->message('success', $this->context->lang('auth.success'));
                    $m->form(false, [], $target, 1000);

                    return $m->toResponse();
                }

                return Response::redirect($target);
            }

            $error = $this->context->lang('auth.error');

            if ($this->isAjax()) {
                $m = new MinStruct();
                $m->error()->message('error', $error);

                return $m->toResponse(422);
            }
        }

        $form = Builder::form();
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $lang . '/login/');
        $form->wrapper()->attrs()->classAdd('auth-form');

        $return = (string) ($this->context->request->query['return'] ?? '');
        if ($return !== '') {
            $form->append(Builder::hidden('return', $return));
        }

        $loginInput = Builder::text('login', $login);
        $loginInput->attrs()->add('placeholder', $this->context->lang('auth.login'));
        $loginInput->attrs()->add('autocomplete', 'username');
        $loginInput->attrs()->add('required', 'required');
        $form->append($loginInput);

        $passwordInput = Builder::password('password');
        $passwordInput->attrs()->add('placeholder', $this->context->lang('auth.password'));
        $passwordInput->attrs()->add('autocomplete', 'current-password');
        $passwordInput->attrs()->add('required', 'required');
        $form->append($passwordInput);

        $rememberInput = Builder::checkbox(
            'remember',
            '1',
            $remember,
            text: $this->context->lang('auth.remember'),
        );
        $rememberInput->attrs()->classAdd('auth-remember');
        $rememberInput->findByTag('input')?->attrs()->add('id', 'remember');
        $form->append($rememberInput);

        $form->append(Builder::button($this->context->lang('auth.submit')));

        $wrap = Builder::div('auth-box');
        $wrap->append(Builder::h(1)->content($this->context->lang('auth.title')));
        if ($error !== null) {
            $wrap->append(Builder::p('auth-error')->content($error));
        }
        $wrap->append($form);

        return $wrap;
    }

    private function target(string $lang): string
    {
        $return = (string) ($this->context->request->post('return') ?? $this->context->request->query['return'] ?? '');

        return SafeReturn::resolve($this->context, $return, '/' . $lang . '/profile/');
    }
}
