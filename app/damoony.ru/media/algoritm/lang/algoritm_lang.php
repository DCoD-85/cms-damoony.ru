<?php

declare(strict_types=1);

namespace damoony_ru\media;

use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\MediaConfig;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Page\Page;

final class algoritm_lang extends Page
{
    protected function content(): Node|null
    {
        $this->useScheme('www');
        $paths = $this->context->service('paths');
        $config = $paths instanceof Paths
            ? MediaConfig::fromFile($paths->root() . '/config/media.config')
            : MediaConfig::empty();

        $wrap = Builder::div('dt_page');
        $wrap->append(Builder::h(1)->content('Музыка'));

        $audio = Builder::el('audio', [
            'id' => 'media-audio',
            'class' => 'dt_player_audio',
            'controls' => 'controls',
            'preload' => 'metadata',
            'data-autoplay' => (string) ($_GET['autoplay'] ?? '0'),
        ]);
        if ($config->streamUrl !== '') {
            $audio->attrs()->add('src', $config->streamUrl);
        }
        $wrap->append($audio);

        if ($config->streamUrl !== '') {
            $wrap->append(Builder::p('dt_player_note')->content('Радио: внешний поток'));
        }

        if ($config->tracks !== []) {
            $tracks = Builder::div('dt_player_tracks');
            foreach ($config->tracks as $track) {
                $button = Builder::el('button', [
                    'type' => 'button',
                    'class' => 'ui-btn dt_player_track',
                    'data-media-src' => $track['url'],
                    'data-media-title' => $track['title'],
                ]);
                $button->content($track['title']);
                $tracks->append($button);
            }
            $wrap->append($tracks);
        }

        if ($config->streamUrl === '' && $config->tracks === []) {
            $wrap->append(Builder::p('dt_player_note')->content(
                'Добавьте поток или треки в config/media.config.',
            ));
        }

        return $wrap;
    }
}
