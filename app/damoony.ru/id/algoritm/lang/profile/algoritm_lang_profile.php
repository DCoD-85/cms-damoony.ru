<?php
declare(strict_types=1);
namespace damoony_ru\id;
use Damoony\Core\Http\Response;
use Damoony\UI\Page\Page;
use Damoony\UI\Builder;
use Damoony\UI\Node;

final class algoritm_lang_profile extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $auth = $this->context->service('auth');
        if (!($auth instanceof \Damoony\Data\Auth\AuthInterface) || !$auth->isAuthenticated()) {
            return Response::redirect('/' . $this->context->domain->language . '/login/');
        }

        $user = $auth->user();
        $login = (string) ($user['login'] ?? $this->context->lang('profile.guest'));

        $wrap = Builder::div('profile-box');
        $wrap->append(Builder::h(1)->content($this->context->lang('profile.title')));
        $wrap->append(Builder::p()->content($this->context->lang('profile.logged_as', ['login' => $login])));
        $wrap->append(Builder::p()->content(
            $this->context->lang('profile.email') . ': ' . (string) ($user['email'] ?? ''),
        ));
        $wrap->append(Builder::p()->content(
            $this->context->lang('profile.status') . ': ' . (string) ($user['status'] ?? ''),
        ));
        $wrap->append(Builder::p()->content(
            $this->context->lang('profile.created') . ': ' . (string) ($user['created_at'] ?? ''),
        ));

        return $wrap;
    }
}
