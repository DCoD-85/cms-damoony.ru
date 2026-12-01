<?php
declare(strict_types=1);
namespace {{namespace}}\www;
use Damoony\Core\Http\Response;
use Damoony\UI\Page\Page;
use Damoony\UI\Builder;
use Damoony\UI\Node;

final class algoritm_lang_login extends Page
{
    protected function content(): Node|Response|null
    {
        $auth = $this->context->service('auth');
        if ($auth instanceof \Damoony\Data\Auth\AuthInterface && $auth->isAuthenticated()) {
            return Response::redirect('/' . $this->context->domain->language . '/profile/');
        }

        $login = '';
        $remember = false;
        if ($this->isPost()) {
            $login = (string) $this->context->request->post('login');
            $password = (string) $this->context->request->post('password');
            $remember = $this->context->request->post('remember') === '1';

            if ($auth instanceof \Damoony\Data\Auth\AuthInterface && $auth->login($login, $password)) {
                if ($remember) {
                    $session = $this->context->service('session');
                    if ($session instanceof \Damoony\Core\Session\NativeSession) {
                        $session->remember(30 * 24 * 60 * 60);
                    }
                }

                $profileUrl = '/' . $this->context->domain->language . '/profile/';
                if ($this->isAjax()) {
                    $m = new \Damoony\UI\Response\MinStruct();
                    $m->ok()->message('success', $this->context->lang('auth.success'));
                    $m->form(false, [], $profileUrl, 1000);
                    return $m->toResponse();
                }
                return Response::redirect($profileUrl);
            }
            // Ошибка через flash → в AJAX прилетит как toast
            $flash = $this->context->service('flash');
            if ($flash instanceof \Damoony\Core\Flash) {
                $flash->add('error', $this->context->lang('auth.error'));
            }
            // При нативном POST (без JS) — рендерим форму заново, тост не нужен
            if (!$this->isAjax()) {
                return Response::redirect($this->context->request->path);
            }
        }

        $form = Builder::form();
        $form->attrs()->add('method', 'POST');
        
        $loginInput = Builder::text('login', $login);
        $loginInput->attrs()->add('placeholder', $this->context->lang('auth.login'));
        $form->append($loginInput);

        $passInput = Builder::password('password');
        $passInput->attrs()->add('placeholder', $this->context->lang('auth.password'));
        $form->append($passInput);

        $rememberInput = Builder::checkbox('remember', '1', $remember);
        $rememberInput->attrs()->add('id', 'remember');
        $form->append(
            Builder::div('auth-remember')->append(
                $rememberInput,
                Builder::label($this->context->lang('auth.remember'), 'remember', 'auth-remember__label'),
            ),
        );

        $form->append(Builder::button($this->context->lang('auth.submit')));

        $wrap = Builder::div('auth-box');
        $wrap->append(Builder::h(1)->content($this->context->lang('auth.title')));
        $wrap->append($form);
        $wrap->append(Builder::p()->append(
            Builder::a('/' . $this->context->domain->language . '/registration/')->content($this->context->lang('auth.register_link')),
        ));

        return $wrap;
    }
}