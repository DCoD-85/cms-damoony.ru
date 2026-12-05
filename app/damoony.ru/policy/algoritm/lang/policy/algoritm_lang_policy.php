<?php

declare(strict_types=1);

namespace damoony_ru\policy;

use Damoony\Core\Http\Response;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang_policy extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        $content = Builder::div('page-content');
        $content->append(Builder::h(1)->content($this->context->lang('policy.title')));

        foreach (['intro', 'cookies', 'data', 'rights'] as $section) {
            $content->append(Builder::h(2)->content($this->context->lang('policy.' . $section . '.title')));
            $content->append(Builder::p()->content($this->context->lang('policy.' . $section . '.text')));
        }

        if (($_COOKIE['damoony_policy'] ?? '') !== 'accepted') {
            $lang = $this->context->domain->language;
            $form = Builder::form();
            $form->wrapper()->attrs()->classAdd('policy-accept-form');
            $form->attrs()->add('action', '/' . $lang . '/policy/accept');
            $form->attrs()->add('method', 'POST');
            $form->append(Builder::button($this->context->lang('policy.accept'), 'submit'));
            $content->append($form);
        }

        return $content;
    }
}
