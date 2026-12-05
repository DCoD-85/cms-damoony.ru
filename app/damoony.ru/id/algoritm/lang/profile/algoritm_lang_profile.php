<?php

declare(strict_types=1);

namespace damoony_ru\id;

use Damoony\Core\Http\Response;
use Damoony\Data\Auth\AuthInterface;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_profile extends Page
{
    protected function content(): Node|Response|null
    {
        $this->useScheme('id');
        $lang = $this->context->domain->language;
        $auth = $this->context->service('auth');
        if (!$auth instanceof AuthInterface || !$auth->isAuthenticated()) {
            return Response::redirect('/' . $lang . '/login/');
        }

        $user = $auth->user();
        $login = (string) ($user['login'] ?? $this->context->lang('profile.guest'));

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content($this->context->lang('profile.title')));
        $wrap->append(Builder::p('dt_page_lead')->content(
            $this->context->lang('profile.logged_as', ['login' => $login]),
        ));

        $profile = Builder::div('dt_profile');
        $rows = [
            ['profile.login', (string) ($user['login'] ?? '')],
            ['profile.email', (string) ($user['email'] ?? '')],
            ['profile.status', (string) ($user['status'] ?? '')],
            ['profile.created', (string) ($user['created_at'] ?? '')],
        ];
        foreach ($rows as [$key, $value]) {
            $row = Builder::div('dt_profile_row');
            $row->append(Builder::div('dt_profile_label')->content($this->context->lang($key)));
            $row->append(Builder::div('dt_profile_value')->content($value));
            $profile->append($row);
        }
        $wrap->append($profile);

        return $wrap;
    }
}
