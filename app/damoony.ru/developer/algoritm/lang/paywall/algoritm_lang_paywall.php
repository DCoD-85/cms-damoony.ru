<?php

declare(strict_types=1);

namespace damoony_ru\developer;

use Damoony\Core\Http\Response;
use Damoony\Core\Time\Clock;
use Damoony\Core\Time\SystemClock;
use Damoony\Data\Account\CooperationRequestProvider;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_paywall extends Page
{
    protected function content(): Node|Response|null
    {
        $lang = $this->context->domain->language;
        $sent = false;
        $error = null;

        if ($this->isPost()) {
            $name = trim((string) $this->context->request->post('name'));
            $email = trim((string) $this->context->request->post('email'));
            $message = trim((string) $this->context->request->post('message'));
            $choice = (string) $this->context->request->post('choice');

            if (!in_array($choice, ['subscription', 'partnership', 'other'], true)) {
                $choice = 'other';
            }
            if ($name === '' || strlen($name) > 120) {
                $error = $this->context->lang('cooperation.error_name');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = $this->context->lang('cooperation.error_email');
            } elseif ($message === '' || strlen($message) > 5000) {
                $error = $this->context->lang('cooperation.error_message');
            }

            $db = $this->context->service('db');
            if ($error === null && $db instanceof Connection) {
                $auth = $this->context->service('auth');
                $user = $auth instanceof AuthInterface ? $auth->user() : null;
                $userId = is_array($user) ? (int) ($user['id'] ?? 0) : 0;
                $clock = $this->context->service('clock');
                $provider = new CooperationRequestProvider(
                    $db,
                    'developer_',
                    $this->context->domain->real,
                    $this->context->domain->allias,
                );
                $provider->create(
                    $userId > 0 ? $userId : null,
                    $name,
                    $email,
                    $message,
                    $choice,
                    $clock instanceof Clock ? $clock->now() : (new SystemClock())->now(),
                );
                $sent = true;
            }
        }

        $wrap = Builder::div('paywall');
        $wrap->append(Builder::h(1)->content($this->context->lang('cooperation.title')));
        $wrap->append(Builder::p()->content($this->context->lang('cooperation.intro')));

        if ($sent) {
            $wrap->append(Builder::p('paywall-success')->content($this->context->lang('cooperation.sent')));

            return $wrap;
        }

        if ($error !== null) {
            $wrap->append(Builder::p('paywall-error')->content($error));
        }

        $form = Builder::form();
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $lang . '/paywall/');
        $form->append(Builder::text('name', '', 'paywall-name'));
        $form->append(Builder::email('email', '', 'paywall-email'));
        $form->append(Builder::textarea('message', '', 5, 'paywall-message'));

        $choice = Builder::select('choice', 'paywall-choice');
        $choice->append(Builder::option('subscription', $this->context->lang('cooperation.choice_subscription')));
        $choice->append(Builder::option('partnership', $this->context->lang('cooperation.choice_partnership')));
        $choice->append(Builder::option('other', $this->context->lang('cooperation.choice_other')));
        $form->append($choice);
        $form->append(Builder::button($this->context->lang('cooperation.submit')));
        $wrap->append($form);

        return $wrap;
    }
}
