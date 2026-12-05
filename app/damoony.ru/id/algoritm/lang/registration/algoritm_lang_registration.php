<?php
declare(strict_types=1);
namespace damoony_ru\id;
use Damoony\Core\App\SafeReturn;
use Damoony\Core\Http\Response;
use Damoony\Core\Flash;
use Damoony\Core\Security\Csrf;
use Damoony\Data\Db\Connection;
use Damoony\UI\Page\Page;
use Damoony\UI\Builder;
use Damoony\UI\Node;

final class algoritm_lang_registration extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if ($auth instanceof \Damoony\Data\Auth\AuthInterface && $auth->isAuthenticated()) {
            return Response::redirect('/' . $lang . '/profile/');
        }

        $errors = [];
        $login = '';
        $email = '';

        if ($this->isPost()) {
            $csrf = $this->context->service('csrf');
            if (!$csrf instanceof Csrf || !$csrf->check($_POST)) {
                $errors[] = $this->context->lang('auth.error_csrf');
            }

            $login = strtolower(trim((string) $this->context->request->post('login')));
            $email = trim((string) $this->context->request->post('email'));
            $password = (string) $this->context->request->post('password');
            $password2 = (string) $this->context->request->post('password2');

            if (preg_match('/^[a-z0-9_]{3,32}$/', $login) !== 1) {
                $errors[] = $this->context->lang('auth.register_error_login');
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = $this->context->lang('auth.register_error_email');
            }
            if (strlen($password) < 8) {
                $errors[] = $this->context->lang('auth.register_error_password');
            }
            if ($password !== $password2) {
                $errors[] = $this->context->lang('auth.register_error_match');
            }

            $db = $this->context->service('db');
            if ($errors === [] && $db instanceof Connection) {
                $provider = new \Damoony\Data\Db\DataProvider\GlobalUserProvider(
                    $db,
                    '',
                    $this->context->domain->real,
                    $this->context->domain->allias,
                );
                if ($provider->exists($login)) {
                    $errors[] = $this->context->lang('auth.register_error_exists');
                } else {
                    $provider->create($login, password_hash($password, PASSWORD_DEFAULT), $email);

                    if ($auth instanceof \Damoony\Data\Auth\AuthInterface && $auth->login($login, $password)) {
                        $return = (string) ($this->context->request->post('return')
                            ?? $this->context->request->query['return']
                            ?? '');

                        return Response::redirect(SafeReturn::resolve(
                            $this->context,
                            $return,
                            '/' . $lang . '/profile/',
                        ));
                    }
                }
            }
        }

        if ($errors !== []) {
            $flash = $this->context->service('flash');
            if ($flash instanceof Flash) {
                foreach ($errors as $error) {
                    $flash->add('error', $error);
                }
            }
        }

        $form = Builder::form();
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $lang . '/registration/');
        $form->wrapper()->attrs()->classAdd('auth-form');

        $return = (string) ($this->context->request->query['return'] ?? '');
        if ($return !== '') {
            $form->append(Builder::hidden('return', $return));
        }

        $table = Builder::el('table', ['class' => 'ui-form-table']);
        $tbody = Builder::tbody();

        $fields = [
            ['login', 'text', 'auth.login', $login, 'username'],
            ['email', 'email', 'auth.email', $email, 'email'],
            ['password', 'password', 'auth.password', '', 'new-password'],
            ['password2', 'password', 'auth.password2', '', 'new-password'],
        ];

        foreach ($fields as [$name, $type, $labelKey, $value, $autocomplete]) {
            $id = 'reg-' . $name;
            $input = match ($type) {
                'text' => Builder::text($name, $value),
                'email' => Builder::email($name, $value),
                'password' => Builder::password($name, $value),
                default => throw new \LogicException('Unsupported input type: ' . $type),
            };
            $input->attrs()->add('id', $id);
            $input->attrs()->add('autocomplete', $autocomplete);
            $input->attrs()->add('required', 'required');
            if ($type === 'password') {
                $input->attrs()->add('minlength', '8');
            }

            $tbody->append(Builder::tr()->append(
                Builder::th(Builder::label($this->context->lang($labelKey), $id)),
                Builder::td($input),
            ));
        }

        $tbody->append(Builder::tr()->append(
            Builder::th(),
            Builder::td(Builder::button($this->context->lang('auth.register_submit'))),
        ));
        $table->append($tbody);
        $form->append($table);

        $wrap = Builder::div('auth-box');
        $wrap->append(Builder::h(1)->content($this->context->lang('auth.register_title')));
        $wrap->append($form);

        return $wrap;
    }
}
