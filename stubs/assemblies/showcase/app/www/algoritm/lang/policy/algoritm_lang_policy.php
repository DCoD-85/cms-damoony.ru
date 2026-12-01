<?php

declare(strict_types=1);

namespace {{namespace}}\www;

use Damoony\UI\Page\Page;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Text;
use Damoony\UI\UrlSanitizer;
use Damoony\Core\Http\Response;

final class algoritm_lang_policy extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        $content = Builder::div('page-content');
        $content->append(Builder::h(1)->content($this->context->lang('policy.title')));

        foreach (['intro', 'cookies', 'data', 'rights'] as $section) {
            $content->append(Builder::h(2)->content($this->context->lang('policy.' . $section . '.title')));
            
            $rawText = strip_tags(
                $this->context->lang('policy.' . $section . '.text'),
                '<a><strong>'
            );
            $content->append(Builder::p()->append(Text::raw($rawText)));
        }

        // No-JS fallback: форма «Принять» (только если куки ещё нет).
        if ((($_COOKIE['damoony_policy'] ?? '') !== 'accepted')) {
            $lang = $this->context->domain->language;
            $form = Builder::form();
            $form->wrapper()->attrs()->classAdd('policy-accept-form');
            $form->attrs()->add('action', '/' . $lang . '/policy/accept');
            $form->attrs()->add('method', 'POST');
            $csrf = $this->context->service('csrf');
            if ($csrf instanceof \Damoony\Core\Security\Csrf) {
                $form->append(Builder::input('hidden', $csrf->fieldName(), $csrf->token()));
            }
            $form->append(Builder::button($this->context->lang('policy.accept'), 'submit'));
            $content->append($form);
        }

        return $content;
    }
}
