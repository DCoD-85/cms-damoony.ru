<?php

declare(strict_types=1);

namespace damoony_ru;

use Damoony\Core\App\PolicyUrl;
use Damoony\Core\Settings\SiteConfig;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;
use Damoony\UI\Text;

final class blocksglobal_policy implements RegionInterface
{
    public function name(): string
    {
        return 'policy';
    }

    public function enabled(): bool
    {
        return true;
    }

    public function render(RegionContext $context): Node
    {
        $site = $context->service('site_config');
        $project = $site instanceof SiteConfig ? $site->project($context->domain->real) : null;
        $mode = $project?->policyMode ?? 'modal';
        if ($mode === 'off' || $mode === 'link') {
            return Builder::div('');
        }

        if (($_COOKIE['damoony_policy'] ?? '') === 'accepted') {
            $hidden = Builder::div('cookie-banner');
            $hidden->attrs()->add('id', 'cookie-banner');
            $hidden->attrs()->classAdd('is-hidden');

            return $hidden;
        }

        $wrap = Builder::div('cookie-banner');
        $wrap->attrs()->add('id', 'cookie-banner');
        $wrap->attrs()->add('data-policy-mode', $mode);
        $wrap->attrs()->classAdd('policy-mode-' . $mode);

        $text = Builder::div('cookie-text');
        $rawText = strip_tags(
            $context->lang('block.policy.text', ['url' => PolicyUrl::canonical($context)]),
            '<a><strong>',
        );
        $text->append(Builder::p()->append(Text::raw($rawText)));
        $wrap->append($text);

        $buttons = Builder::div('cookie-buttons');
        $form = Builder::form();
        $form->withoutWrapper();
        $form->attrs()->add('method', 'POST');
        $form->attrs()->add('action', '/' . $context->domain->language . '/policy/accept');
        $form->attrs()->classAdd('cookie-accept-form');
        $accept = Builder::button('', 'submit', 'btn-accept');
        $accept->content($context->lang('block.policy.accept'));
        $form->append($accept);
        $buttons->append($form);

        $decline = Builder::button('', 'button', 'btn-decline');
        $decline->attrs()->add('data-action', 'close');
        $decline->content($context->lang('block.policy.decline'));
        $buttons->append($decline);

        $wrap->append($buttons);

        return $wrap;
    }
}
