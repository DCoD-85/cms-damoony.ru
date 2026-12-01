<?php

declare(strict_types=1);

namespace Damoony\Ai;

use Damoony\Cli\Result;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;

/**
 * Пошаговые действия мастера (domain → allias → plan → content → skin → finish).
 */
final class WizardSteps
{
    public const NAME_RE = '/^[a-z][a-z0-9_]*$/';
    public const DOMAIN_RE = '/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}$/';

    public function __construct(private readonly Paths $paths)
    {
    }

    public function setDomain(WizardSession $session, string $domain, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_INIT) {
            $r->error('Invalid stage for domain. Expected: init, current: ' . $session->stage());
            return;
        }

        if (!preg_match(self::DOMAIN_RE, $domain) || str_contains($domain, '..')) {
            $r->error('Invalid domain format. Must be FQDN (e.g., example.ru)');
            return;
        }

        $session->set('domain', $domain);
        $session->advanceTo(WizardSession::STAGE_DOMAIN);
    }

    public function setAllias(WizardSession $session, string $allias, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_DOMAIN) {
            $r->error('Invalid stage for allias. Expected: domain, current: ' . $session->stage());
            return;
        }

        if (!preg_match(self::NAME_RE, $allias)) {
            $r->error('Invalid allias name. Must be lowercase alphanumeric with underscores.');
            return;
        }

        // КРЕМЕНЬ: Проверяем наличие папки на диске И запись в конфиге
        $domain = (string) $session->get('domain');
        $alliasDir = $this->paths->algoritm($domain, $allias);

        $siteFile = $this->paths->siteConfig();
        $existing = [];
        if (is_file($siteFile)) {
            try {
                $existing = SiteConfig::fromFile($siteFile)->project($domain)?->aliasNames() ?? [];
            } catch (\Throwable $e) {
                $r->error('site.config не читается: ' . $e->getMessage());

                return;
            }
        }

        if (is_dir($alliasDir) || in_array($allias, $existing, true)) {
            $r->error("Алиас '{$allias}' уже занят. Выберите другое имя для сайта (или попросите администратора освободить его).");
            return;
        }

        $session->set('allias', $allias);
        $session->advanceTo(WizardSession::STAGE_ALLIAS);
    }

    public function setPlan(WizardSession $session, mixed $pages, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_ALLIAS) {
            $r->error('Invalid stage for plan. Expected: allias, current: ' . $session->stage());
            return;
        }

        if (!is_array($pages)) {
            $r->error('Plan must be an array of pages.');
            return;
        }

        $names = [];
        $plan = [];
        $hasRoot = false;

        foreach ($pages as $page) {
            if (!is_array($page)) {
                $r->error('Each page must be an object.');
                return;
            }

            $name = (string) ($page['name'] ?? '');
            $parent = $page['parent'] ?? null;
            $title = (string) ($page['title'] ?? '');

            if ($name === '__root__') {
                if ($hasRoot) {
                    $r->error('Duplicate __root__ page.');
                    return;
                }
                $hasRoot = true;
                if ($parent !== null && $parent !== '') {
                    $r->error('__root__ cannot have a parent.');
                    return;
                }
            } else {
                if (!preg_match(self::NAME_RE, $name)) {
                    $r->error("Invalid page name '{$name}'. Must be lowercase alphanumeric with underscores.");
                    return;
                }
                if (isset($names[$name])) {
                    $r->error("Duplicate page name '{$name}'.");
                    return;
                }
                $names[$name] = true;
            }

            if ($parent !== null && $parent !== '' && $parent !== '__root__') {
                if (!preg_match(self::NAME_RE, (string) $parent)) {
                    $r->error("Invalid parent name '{$parent}' for page '{$name}'.");
                    return;
                }
            }

            $plan[] = ['name' => $name, 'title' => $title, 'parent' => $parent === '' ? null : $parent];
        }

        if (!$hasRoot) {
            $r->error('Plan must include exactly one __root__ page.');
            return;
        }

        foreach ($plan as $p) {
            if ($p['name'] === '__root__') {
                continue;
            }
            $parent = $p['parent'];
            if ($parent !== null && $parent !== '__root__' && !isset($names[$parent])) {
                $r->error("Parent '{$parent}' for page '{$p['name']}' does not exist in the plan.");
                return;
            }
        }

        $session->set('plan', $plan);
        $session->advanceTo(WizardSession::STAGE_PLAN);
    }

    public function setContent(WizardSession $session, string $page, mixed $blocks, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_PLAN && $session->stage() !== WizardSession::STAGE_CONTENT) {
            $r->error('Invalid stage for content. Expected: plan or content, current: ' . $session->stage());
            return;
        }

        $plan = $session->get('plan', []);
        $found = false;
        foreach ($plan as $p) {
            if ($p['name'] === $page) {
                $found = true;
                break;
            }
        }

        if (!$found) {
            $r->error("Page '{$page}' not found in the plan.");
            return;
        }

        if (!is_array($blocks)) {
            $r->error('Blocks must be an array.');
            return;
        }

        $content = $session->get('content', []);
        $content[$page] = $blocks;
        $session->set('content', $content);
        $session->advanceTo(WizardSession::STAGE_CONTENT);
    }

    public function setWidgets(WizardSession $session, mixed $widgets, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_PLAN && $session->stage() !== WizardSession::STAGE_CONTENT) {
            $r->error('Invalid stage for widgets. Expected: plan or content, current: ' . $session->stage());
            return;
        }

        if (!is_array($widgets)) {
            $r->error('Widgets must be an array.');
            return;
        }

        $session->set('widgets', $widgets);
    }

    public function setSkin(WizardSession $session, string $file, string $content, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_CONTENT && $session->stage() !== WizardSession::STAGE_SKIN) {
            $r->error('Invalid stage for skin. Expected: content or skin, current: ' . $session->stage());
            return;
        }

        if (!preg_match('/^(css\/[a-z0-9_]+\.css|js\/main\.js)$/', $file)) {
            $r->error('Invalid skin file. Allowed: css/*.css, js/main.js');
            return;
        }

        $skins = $session->get('skin', []);
        $skins[$file] = $content;
        $session->set('skin', $skins);
        $session->advanceTo(WizardSession::STAGE_SKIN);
    }

    public function finish(WizardSession $session, Result $r): void
    {
        if ($session->stage() !== WizardSession::STAGE_CONTENT && $session->stage() !== WizardSession::STAGE_SKIN) {
            $r->error('Invalid stage for finish. Expected: content or skin, current: ' . $session->stage());
            return;
        }

        $plan = $session->get('plan', []);
        $content = $session->get('content', []);

        foreach ($plan as $p) {
            if (!isset($content[$p['name']])) {
                $r->error("Missing content for page '{$p['name']}'. Use wizard:content first.");
                return;
            }
        }

        $session->advanceTo(WizardSession::STAGE_READY);
    }
}
