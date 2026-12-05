<?php

$children = [
    ['tag' => 'header', 'class' => 'dt_top', 'slot' => 'top'],
    ['tag' => 'aside', 'class' => 'dt_left', 'slot' => 'left'],
    ['tag' => 'main', 'class' => 'dt_center', 'slot' => 'center'],
    ['tag' => 'footer', 'class' => 'dt_footer', 'slot' => 'footer'],
    ['tag' => 'div', 'class' => 'dt_policy', 'slot' => 'policy'],
    ['tag' => 'div', 'class' => 'dt_toast', 'slot' => 'toast'],
];

$shared = [
    '/media/shared/css/layout.css',
    '/media/shared/css/blocks/top.css',
    '/media/shared/css/blocks/left.css',
    '/media/shared/css/blocks/center.css',
    '/media/shared/css/blocks/footer.css',
    '/media/shared/css/blocks/policy.css',
    '/media/shared/css/blocks/toast.css',
];

$skin = [
    '/media/{real}/{skin_path}/css/main.css',
    '/media/{real}/{skin_path}/css/blocks.css',
    '/media/{real}/{skin_path}/css/top.css',
    '/media/{real}/{skin_path}/css/left.css',
    '/media/{real}/{skin_path}/css/center.css',
    '/media/{real}/{skin_path}/css/footer.css',
    '/media/{real}/{skin_path}/css/policy.css',
    '/media/{real}/{skin_path}/css/toast.css',
    '/media/{real}/{skin_path}/css/components.css',
    '/media/{real}/{skin_path}/css/mobile.css',
];

return [
    'tag' => 'div',
    'class' => 'dt',
    'children' => $children,
    'meta' => [
        'css' => array_merge($shared, $skin),
        'js' => [
            '/media/shared/scripts/cliajax.js',
            '/media/shared/scripts/policy.js',
            '/media/shared/scripts/media-player.js',
        ],
        'favicon' => '/media/damoony.ru/shared/ico.ico',
    ],
];
