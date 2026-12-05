<?php

declare(strict_types=1);

namespace damoony_ru\policy;

use Damoony\Core\Http\Response;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;
use Damoony\UI\Text;

final class algoritm_lang extends Page
{
    protected array $ajaxBlocks = ['top', 'center'];

    protected function content(): Node|Response|null
    {
        $this->useScheme('www');
        $content = Builder::div('dt_page');
        $content->append(Builder::h(1)->content($this->context->lang('policy.title')));

        foreach (['intro', 'cookies', 'data', 'rights'] as $section) {
            $content->append(Builder::h(2)->content($this->context->lang('policy.' . $section . '.title')));
            $rawText = strip_tags($this->context->lang('policy.' . $section . '.text'), '<a><strong>');
            $content->append(Builder::p()->append(Text::raw($rawText)));
        }

        return $content;
    }
}
