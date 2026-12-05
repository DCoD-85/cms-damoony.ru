<?php

declare(strict_types=1);

namespace damoony_ru;

use Damoony\Core\Settings\SiteConfig;
use Damoony\Data\Auth\AuthInterface;
use Damoony\UI\Builder;
use Damoony\UI\Node;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Region\RegionInterface;

final class blocksglobal_top implements RegionInterface
{
    public function name(): string
    {
        return 'top';
    }

    public function enabled(): bool
    {
        return true;
    }

    public function render(RegionContext $context): Node
    {
        $site = $context->service('site_config');
        $project = $site instanceof SiteConfig ? $site->project($context->domain->real) : null;
        $aliasSettings = $project?->alias($context->domain->allias);

        $langs = $aliasSettings?->langs ?? ['ru', 'en'];
        if ($langs === []) {
            $langs = ['ru', 'en'];
        }

        $currentPath = $context->request->path;
        $segments = explode('/', trim($currentPath, '/'));
        $pathLang = $segments[0] ?? '';
        $currentLang = in_array($pathLang, $langs, true) ? $pathLang : $context->domain->language;

        $pathWithoutLang = $currentPath;
        if (str_starts_with($currentPath, '/' . $currentLang)) {
            $pathWithoutLang = substr($currentPath, strlen('/' . $currentLang));
        }
        if ($pathWithoutLang === '') {
            $pathWithoutLang = '/';
        }

        $host = $context->domain->domain;
        $alias = $context->domain->allias;
        if ($alias !== '' && str_starts_with($host, $alias . '.')) {
            $host = substr($host, strlen($alias) + 1);
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $idBase = $scheme . '://id.' . $host;
        $return = $scheme . '://' . $context->domain->domain . $currentPath;

        $wrap = Builder::div('dt_inner');
        $nav = Builder::div('dt_top_nav');

        $logo = Builder::div('dt_logo');
        $logo->append(Builder::a('/' . $currentLang . '/')->content($alias === 'id' ? 'Damoony ID' : $context->lang('name')));
        $nav->append($logo);

        $mainMenu = Builder::ul('dt_main_menu');
        foreach (['www', 'docs', 'news', 'developer'] as $projectAlias) {
            if ($project !== null && !$project->hasAlias($projectAlias)) {
                continue;
            }
            $label = $projectAlias === 'www' ? 'Damoony' : ucfirst($projectAlias);
            $link = Builder::a($scheme . '://' . $projectAlias . '.' . $host . '/' . $currentLang . '/')->content($label);
            if ($projectAlias === $alias) {
                $link->attrs()->classAdd('active');
            }
            $mainMenu->append(Builder::li()->append($link));
        }
        $nav->append($mainMenu);

        if ($alias !== 'media') {
            $music = Builder::el('button', [
                'type' => 'button',
                'class' => 'ui-btn dt_music',
                'data-media-player' => $scheme . '://media.' . $host . '/' . $currentLang . '/',
            ]);
            $music->content('Музыка');
            $nav->append($music);
        }

        $authMenu = Builder::ul('dt_auth_menu');
        $auth = $context->service('auth');
        if ($auth instanceof AuthInterface && $auth->isAuthenticated()) {
            $user = $auth->user();
            $name = (string) ($user['login'] ?? $context->lang('profile.title'));
            $authMenu->append(Builder::li()->append(
                Builder::a($idBase . '/' . $currentLang . '/profile/')->content($name),
            ));
            $authMenu->append(Builder::li()->append(
                Builder::a($idBase . '/' . $currentLang . '/logout/')->content($context->lang('menu.logout')),
            ));
        } else {
            $authReturn = str_contains($currentPath, '/login/') || str_contains($currentPath, '/registration/')
                ? '/' . $currentLang . '/'
                : $return;
            $authMenu->append(Builder::li()->append(
                Builder::a($idBase . '/' . $currentLang . '/login/?return=' . rawurlencode($authReturn))
                    ->content($context->lang('menu.login')),
            ));
            $authMenu->append(Builder::li()->append(
                Builder::a($idBase . '/' . $currentLang . '/registration/?return=' . rawurlencode($authReturn))
                    ->content($context->lang('menu.register')),
            ));
        }
        $nav->append($authMenu);
        $wrap->append($nav);

        $switchers = Builder::div('dt_switchers');

        $langSwitcher = Builder::div('dt_lang_switcher');
        $langSwitcher->append(Builder::span('dt_label')->content('Lang: '));
        foreach ($langs as $code) {
            $url = '/' . $code . ($pathWithoutLang === '/' ? '/' : $pathWithoutLang);
            $link = Builder::a($url)->content(strtoupper($code));
            if ($code === $currentLang) {
                $link->attrs()->classAdd('active');
            }
            $langSwitcher->append($link);
        }
        $switchers->append($langSwitcher);

        $paths = $context->service('paths');
        if ($paths instanceof \Damoony\Core\Files\Paths) {
            $skinRoot = $paths->media($context->domain->real, $context->domain->allias) . '/skin';
            $skins = is_dir($skinRoot) ? array_values(array_filter(
                scandir($skinRoot) ?: [],
                static fn (string $dir): bool => $dir !== '.' && $dir !== '..' && is_dir($skinRoot . '/' . $dir),
            )) : [];
            sort($skins);
            $preferred = ['light' => 0, 'dark' => 1];
            usort($skins, static fn (string $a, string $b): int => ($preferred[$a] ?? 99) <=> ($preferred[$b] ?? 99));
            if (count($skins) > 1) {
                $skinSwitcher = Builder::div('dt_skin_switcher');
                $skinSwitcher->append(Builder::span('dt_label')->content('Skin: '));
                foreach ($skins as $skin) {
                    $link = Builder::a('/' . $currentLang . '/skin/' . $skin . '/')->content(ucfirst($skin));
                    if ($skin === $context->domain->skin) {
                        $link->attrs()->classAdd('active');
                    }
                    $skinSwitcher->append($link);
                }
                $switchers->append($skinSwitcher);
            }
        }

        $wrap->append($switchers);

        return $wrap;
    }
}
