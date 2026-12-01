<?php

declare(strict_types=1);

namespace Damoony\Cli\Commands;

use Damoony\Cli\CommandInterface;
use Damoony\Cli\Context;
use Damoony\Cli\Result;
use Damoony\Core\Assembly\AssemblyBuilder;
use Damoony\Core\Assembly\AssemblyManifest;
use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;
use RuntimeException;
use Throwable;

/**
 * new --assembly=developer — проект из готовой сборки (stubs/assemblies/).
 *
 * Сборка раскладывается в app/{folder}/ и www/media/{folder}/{alias}/ с подстановкой
 * {{domain}}, {{real}}, {{alias}}, {{namespace}}. Конфиг дополняется проектом,
 * миррором и алиасом; языки берутся из assembly.json (langs), с оверрайдами --langs
 * и --default-lang.
 */
final class NewCommand implements CommandInterface
{
    private const ALIAS_RE = '/^[a-z][a-z0-9_]*$/';

    private readonly ProjectLanguageResolver $langs;

    public function __construct(
        private readonly Paths $paths,
        private readonly SiteConfig $site,
        private readonly SiteConfigWriter $writer,
    ) {
        $this->langs = new ProjectLanguageResolver($paths);
    }

    public function name(): string
    {
        return 'new';
    }

    public function description(): string
    {
        return 'Создать проект из сборки (--assembly=minimal, языки из assembly.json)';
    }

    public function run(array $args, Context $context): Result
    {
        $r = new Result();

        $domain = SiteConfig::normalizeHost((string) ($args['domain'] ?? ''));
        $assembly = (string) ($args['assembly'] ?? 'developer');
        $alias = (string) ($args['alias'] ?? 'www');
        $langsArg = trim((string) ($args['langs'] ?? ''));
        $defaultArg = trim((string) ($args['default-lang'] ?? ($args['default_lang'] ?? '')));

        if ($domain === '' || !SiteConfig::isValidHost($domain)) {
            $r->error('Некорректный домен');

            return $r;
        }
        if (preg_match(self::ALIAS_RE, $alias) !== 1) {
            $r->error('Некорректный алиас');

            return $r;
        }

        $existing = $this->site->project($domain);
        $folder = $existing === null ? $domain : $existing->folder;
        $namespace = $existing === null
            ? (string) ($args['namespace'] ?? str_replace(['.', '-'], '_', $domain))
            : $existing->namespace;
        $force = isset($args['force']) && !in_array((string) $args['force'], ['0', 'false'], true);

        try {
            $manifest = AssemblyManifest::fromDirectory($this->paths, $assembly);
        } catch (RuntimeException $e) {
            $r->error($e->getMessage());

            return $r;
        }

        try {
            [$projectLangs, $defaultLang, $aliasLangs] = $this->langs->resolve(
                $manifest,
                $langsArg,
                $defaultArg,
                $alias,
            );
            $this->langs->assertI18n($assembly, $projectLangs, $manifest, $langsArg);
        } catch (RuntimeException $e) {
            $r->error($e->getMessage());

            return $r;
        }

        if ($context->isDryRun()) {
            $context->step(sprintf('Dry-run: проект %s из сборки %s (app/%s)', $domain, $assembly, $folder));
            $r->data = [
                'project' => $domain,
                'folder' => $folder,
                'assembly' => $assembly,
                'alias' => $alias,
                'aliases' => $manifest->aliases(),
                'langs' => $projectLangs,
                'default_lang' => $defaultLang,
                'alias_langs' => $aliasLangs,
                'force' => $force,
                'dry_run' => true,
            ];

            return $r;
        }

        if ($force) {
            $appDir = $this->paths->domain($folder);
            $mediaDir = $this->paths->media($folder, $alias);

            if (is_dir($appDir) && !Fs::rmrf($appDir)) {
                $r->error('Не удалось очистить app/' . $folder);

                return $r;
            }
            if (is_dir($mediaDir) && !Fs::rmrf($mediaDir)) {
                $r->error('Не удалось очистить media/' . $folder . '/' . $alias);

                return $r;
            }

            $context->step('Старые файлы проекта удалены (--force)', true, $domain);
        }

        try {
            new AssemblyBuilder($this->paths)->build($assembly, $domain, [
                'namespace' => $namespace,
                'real' => $folder,
                'alias' => $alias,
            ]);
        } catch (Throwable $e) {
            $r->error('Сборка не применена: ' . $e->getMessage());

            return $r;
        }

        $aliases = $manifest->aliases();
        if (!in_array($alias, $aliases, true)) {
            array_unshift($aliases, $alias);
        }

        try {
            $this->writer->ensureProject($domain, $folder, $namespace);
            $this->writer->ensureMirror($domain, $domain);
            foreach ($aliases as $aliasName) {
                $langsForAlias = $aliasName === $alias
                    ? $aliasLangs
                    : $this->langs->aliasLangsFor($manifest, $aliasName, $defaultLang);
                $this->writer->ensureAlias($domain, $aliasName, $langsForAlias);
                $this->writer->setAliasLangs($domain, $aliasName, $langsForAlias);
            }
            $this->writer->setProjectLangs($domain, $projectLangs);

            if ($force) {
                $data = $this->writer->load();
                $existingAliases = array_keys($data['domains_app'][$domain]['aliases'] ?? []);
                foreach (array_diff($existingAliases, $aliases) as $staleAlias) {
                    $this->writer->removeAlias($domain, (string) $staleAlias);
                }
            }

            $this->writer->setProjectValue($domain, 'scheme', 'www');
            $this->writer->setProjectValue($domain, 'default_alias', $aliases[0]);
            $this->writer->setProjectValue($domain, 'stub', 'maintenance');
        } catch (RuntimeException $e) {
            $r->error('Конфиг не обновлён: ' . $e->getMessage());

            return $r;
        }

        $r->data = [
            'project' => $domain,
            'folder' => $folder,
            'namespace' => $namespace,
            'assembly' => $assembly,
            'alias' => $alias,
            'aliases' => $aliases,
            'langs' => $projectLangs,
            'default_lang' => $defaultLang,
            'alias_langs' => $aliasLangs,
            'app_dir' => Fs::rel($this->paths->domain($folder), $this->paths->root()),
        ];

        $context->step('Проект собран из сборки: ' . $assembly, true, $domain);

        return $r;
    }

}
