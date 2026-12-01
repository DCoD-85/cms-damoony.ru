<?php

declare(strict_types=1);

namespace Damoony\Cli\Commands;

use Damoony\Cli\CommandInterface;
use Damoony\Cli\Context;
use Damoony\Cli\Result;
use Damoony\Core\Config;
use Damoony\Core\Files\Fs;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;
use RuntimeException;
use Throwable;

/**
 * site:config:migrate — перенос legacy site.config.old в схему domains_app.
 *
 * Источник: config/site.config.old (domains_real/domains_mirrors/...).
 * Цель: config/site.config. Существующая цель уходит в config/.trash/ (с --force).
 */
final class MigrateSiteConfigCommand implements CommandInterface
{
    private readonly SiteConfigLegacyConverter $converter;

    public function __construct(
        private readonly Paths $paths,
        private readonly SiteConfigWriter $writer,
    ) {
        $this->converter = new SiteConfigLegacyConverter();
    }

    public function name(): string
    {
        return 'site:config:migrate';
    }

    public function description(): string
    {
        return 'Перенести site.config.old (domains_real) в схему domains_app';
    }

    public function run(array $args, Context $context): Result
    {
        $r = new Result();

        $source = $this->paths->root() . '/config/site.config.old';
        $target = $this->writer->path();
        $dry = isset($args['dry']);
        $force = isset($args['force']);

        if (!is_file($source)) {
            $r->error('Источник не найден: ' . $source);

            return $r;
        }

        if (is_file($target) && !$force && !$dry) {
            $r->error('Цель уже существует: ' . $target . ' (используйте --force, старый файл уйдёт в карантин)');

            return $r;
        }

        try {
            $legacy = Config::fromFile($source)->all();
            [$migrated, $warnings] = $this->converter->convert($legacy);
        } catch (Throwable $e) {
            $r->error('Миграция невозможна: ' . $e->getMessage());

            return $r;
        }

        foreach ($warnings as $warning) {
            $r->warn($warning);
        }

        $projects = $migrated['domains_app'] ?? [];

        $context->step(sprintf(
            'Проектов: %d, хостов: %d, алиасов: %d',
            count($projects),
            $this->converter->hostsCount($projects),
            $this->converter->aliasesCount($projects),
        ));

        if ($dry) {
            $context->step('Dry-run: файл не записан');

            $r->data = [
                'dry_run' => true,
                'projects' => array_keys($projects),
                'preview' => $migrated,
            ];

            return $r;
        }

        if (is_file($target)) {
            $trash = $this->paths->root() . '/config/.trash/site.config_' . time();
            Fs::mkdir(dirname($trash));
            if (!@rename($target, $trash)) {
                $r->error('Не удалось увести старый site.config в карантин');

                return $r;
            }
            $r->file(Fs::rel($trash, $this->paths->root()));
            $context->step('Существующий site.config в карантине', true, Fs::rel($trash, $this->paths->root()));
        }

        try {
            $this->writer->save($migrated);
        } catch (RuntimeException $e) {
            $r->error('Не удалось записать site.config: ' . $e->getMessage());

            return $r;
        }

        // Валидация тем же ридером, которым работает CLI.
        try {
            SiteConfig::fromFile($target);
        } catch (Throwable $e) {
            $r->error('Записанный конфиг не проходит валидацию: ' . $e->getMessage());

            return $r;
        }

        $r->file(Fs::rel($target, $this->paths->root()));

        $r->data = [
            'projects' => array_keys($projects),
            'hosts' => $this->converter->hostsCount($projects),
            'aliases' => $this->converter->aliasesCount($projects),
            'file' => Fs::rel($target, $this->paths->root()),
        ];

        $context->step('Конфиг мигрирован', true);

        return $r;
    }

}
