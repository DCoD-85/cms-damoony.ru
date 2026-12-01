<?php

declare(strict_types=1);

namespace Damoony\Cli;

use Damoony\Cli\Commands\AccountApproveCommand;
use Damoony\Cli\Commands\AccountRequestCommand;
use Damoony\Cli\Commands\AccountSetPasswordCommand;
use Damoony\Cli\Commands\Admin2faDisableCommand;
use Damoony\Cli\Commands\AdminCreateCommand;
use Damoony\Cli\Commands\AdminPasswordCommand;
use Damoony\Cli\Commands\AlertNotifyCommand;
use Damoony\Cli\Commands\AlliasListCommand;
use Damoony\Cli\Commands\AlliasNewCommand;
use Damoony\Cli\Commands\AlliasRemoveCommand;
use Damoony\Cli\Commands\ApiReflectCommand;
use Damoony\Cli\Commands\BackupCreateCommand;
use Damoony\Cli\Commands\BackupRestoreCommand;
use Damoony\Cli\Commands\BlockEditCommand;
use Damoony\Cli\Commands\BlockListCommand;
use Damoony\Cli\Commands\BlockNewCommand;
use Damoony\Cli\Commands\BlockRemoveCommand;
use Damoony\Cli\Commands\BlockWriteCommand;
use Damoony\Cli\Commands\BuildPruneCommand;
use Damoony\Cli\Commands\ContentGcCommand;
use Damoony\Cli\Commands\ContentListCommand;
use Damoony\Cli\Commands\ContentRemoveCommand;
use Damoony\Cli\Commands\ContentStoreCommand;
use Damoony\Cli\Commands\CronRunCommand;
use Damoony\Cli\Commands\DataproviderAddMethodCommand;
use Damoony\Cli\Commands\DbCallCommand;
use Damoony\Cli\Commands\DbDescribeCommand;
use Damoony\Cli\Commands\DbMethodsCommand;
use Damoony\Cli\Commands\DbMigrateCommand;
use Damoony\Cli\Commands\DbMutateCommand;
use Damoony\Cli\Commands\DbSchemaCommand;
use Damoony\Cli\Commands\DomainBindCommand;
use Damoony\Cli\Commands\DomainListCommand;
use Damoony\Cli\Commands\DomainNewCommand;
use Damoony\Cli\Commands\DomainRemoveCommand;
use Damoony\Cli\Commands\DomainUnbindCommand;
use Damoony\Cli\Commands\FillerEditCommand;
use Damoony\Cli\Commands\FillerListCommand;
use Damoony\Cli\Commands\FillerNewCommand;
use Damoony\Cli\Commands\FillerToggleCommand;
use Damoony\Cli\Commands\FillerWriteCommand;
use Damoony\Cli\Commands\HealthCheckCommand;
use Damoony\Cli\Commands\InitCommand;
use Damoony\Cli\Commands\InstallApproveCommand;
use Damoony\Cli\Commands\InstallClaimCommand;
use Damoony\Cli\Commands\InstallCreateCommand;
use Damoony\Cli\Commands\LangAddCommand;
use Damoony\Cli\Commands\LangCheckCommand;
use Damoony\Cli\Commands\LangDeriveCommand;
use Damoony\Cli\Commands\LangListCommand;
use Damoony\Cli\Commands\LangRemoveCommand;
use Damoony\Cli\Commands\LangRepairCommand;
use Damoony\Cli\Commands\LangSyncCommand;
use Damoony\Cli\Commands\MemberApproveCommand;
use Damoony\Cli\Commands\MetricsSnapshotCommand;
use Damoony\Cli\Commands\MigratePageRulesCommand;
use Damoony\Cli\Commands\MigrateSiteConfigCommand;
use Damoony\Cli\Commands\NewCommand;
use Damoony\Cli\Commands\PageListCommand;
use Damoony\Cli\Commands\PageNewCommand;
use Damoony\Cli\Commands\PageReadCommand;
use Damoony\Cli\Commands\PageToggleCommand;
use Damoony\Cli\Commands\PageWriteCommand;
use Damoony\Cli\Commands\ReportDailyCommand;
use Damoony\Cli\Commands\SchemeCopyCommand;
use Damoony\Cli\Commands\SchemeListCommand;
use Damoony\Cli\Commands\SchemeNewCommand;
use Damoony\Cli\Commands\SchemeRemoveCommand;
use Damoony\Cli\Commands\SchemeSaveCommand;
use Damoony\Cli\Commands\SessionApplyCommand;
use Damoony\Cli\Commands\SessionDiscardCommand;
use Damoony\Cli\Commands\SessionListCommand;
use Damoony\Cli\Commands\SessionStartCommand;
use Damoony\Cli\Commands\SiteScanCommand;
use Damoony\Cli\Commands\SkinEditCommand;
use Damoony\Cli\Commands\SkinListCommand;
use Damoony\Cli\Commands\SkinNewCommand;
use Damoony\Cli\Commands\SkinRemoveCommand;
use Damoony\Cli\Commands\StructureCheckCommand;
use Damoony\Cli\Commands\StructureRepairCommand;
use Damoony\Cli\Commands\SystemCleanCommand;
use Damoony\Cli\Commands\SystemScanCommand;
use Damoony\Cli\Commands\TrashClearCommand;
use Damoony\Cli\Commands\UserNewCommand;
use Damoony\Cli\Identity\IdentityStore;
use Damoony\Cli\Scaffold\Scaffolder;
use Damoony\Cli\Support\BlockFileEditor;
use Damoony\Cli\Support\ContentLayout;
use Damoony\Cli\Support\ContentRefs;
use Damoony\Cli\Support\ProviderInvoker;
use Damoony\Cli\Support\Quarantine;
use Damoony\Cli\Support\SessionGuard;
use Damoony\Cli\Support\SessionWorkspace;
use Damoony\Cli\Support\TargetResolver;
use Damoony\Cli\Support\TrashScanner;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\MaintenanceConfig;
use Damoony\Core\Settings\ObservabilityConfig;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\SiteConfigWriter;
use Damoony\Data\Admin\AdminAuthRepository;
use Damoony\Data\Admin\AdminAuthService;
use Damoony\Data\Db\Connection;
use Damoony\Data\Persona\PersonaRepository;
use Damoony\Diagnostics\StructureChecker;
use Damoony\UI\Region\FillerState;

/**
 * Реестр CLI (схема domains_app).
 *
 * Читает config/site.config. Старый формат не поддерживается:
 * он переносится командой site:config:migrate.
 */
final class Registry
{
    public static function configPath(string $root): string
    {
        return $root . '/config/site.config';
    }

    public static function build(string $root, ?Connection $db = null): CommandRegistry
    {
        $configPath = self::configPath($root);

        $paths = new Paths($root);
        // Свежая установка: конфига ещё нет — работаем с пустым, writer создаст файл.
        $site = is_file($configPath) ? SiteConfig::fromFile($configPath) : SiteConfig::empty();
        $maintenance = MaintenanceConfig::fromFile($root . '/config/maintenance.config');
        $observability = ObservabilityConfig::fromFile($root . '/config/observability.config');
        $writer = new SiteConfigWriter($configPath);
        $scaffolder = new Scaffolder($paths);
        $quarantine = new Quarantine();
        $resolver = new TargetResolver($site);
        $contentRefs = new ContentRefs($paths);
        $sessionGuard = new SessionGuard($paths);
        $blockEditor = new BlockFileEditor($paths);
        $workspace = new SessionWorkspace($paths);
        $contentLayout = new ContentLayout($paths);
        $trashScanner = new TrashScanner($paths);
        $providerInvoker = new ProviderInvoker($paths);
        $structureChecker = new StructureChecker($paths, $site, new FillerState($paths));

        $registry = new CommandRegistry();
        $registry->add(new HelpCommand($registry));
        $registry->add(new InitCommand(new IdentityStore($root), $root));
        $registry->add(new DomainListCommand($paths, $site));
        $registry->add(new DomainNewCommand($paths, $site, $writer, $scaffolder));
        $registry->add(new DomainBindCommand($site, $writer));
        $registry->add(new DomainUnbindCommand($site, $writer));
        $registry->add(new DomainRemoveCommand($paths, $site, $writer, $quarantine));
        $registry->add(new AlliasListCommand($paths, $site));
        $registry->add(new AlliasNewCommand($paths, $site, $writer, $scaffolder));
        $registry->add(new AlliasRemoveCommand($paths, $site, $writer, $quarantine));
        $registry->add(new PageListCommand($paths, $resolver));
        $registry->add(new PageNewCommand($paths, $resolver, $sessionGuard));
        $registry->add(new PageReadCommand($paths, $resolver));
        $registry->add(new PageWriteCommand($paths, $resolver, $contentRefs, $sessionGuard));
        $registry->add(new PageToggleCommand($paths, $resolver));
        $registry->add(new SchemeListCommand($paths, $site));
        $registry->add(new SchemeNewCommand($paths, $site));
        $registry->add(new SchemeCopyCommand($paths, $site));
        $registry->add(new SchemeSaveCommand($paths, $site, $sessionGuard));
        $registry->add(new SchemeRemoveCommand($paths, $site, $quarantine));
        $registry->add(new BlockListCommand($paths, $site));
        $registry->add(new BlockNewCommand($paths, $site));
        $registry->add(new BlockWriteCommand($paths, $site, $sessionGuard));
        $registry->add(new BlockEditCommand($paths, $site, $blockEditor));
        $registry->add(new BlockRemoveCommand($paths, $site, $quarantine));
        $registry->add(new FillerListCommand($paths, $resolver));
        $registry->add(new FillerNewCommand($paths, $resolver));
        $registry->add(new FillerWriteCommand($paths, $resolver, $sessionGuard));
        $registry->add(new FillerEditCommand($paths, $resolver, $blockEditor));
        $registry->add(new FillerToggleCommand($paths, $resolver));
        $registry->add(new SkinListCommand($paths, $resolver));
        $registry->add(new SkinNewCommand($paths, $resolver, $scaffolder));
        $registry->add(new SkinEditCommand($paths, $resolver, $sessionGuard));
        $registry->add(new SkinRemoveCommand($paths, $resolver, $quarantine));
        $registry->add(new LangListCommand($paths, $site));
        $registry->add(new LangAddCommand($paths, $site, $writer));
        $registry->add(new LangRemoveCommand($paths, $site, $writer, $quarantine));
        $registry->add(new LangRepairCommand($paths, $site, $writer));
        $registry->add(new LangSyncCommand($paths, $site, $writer));
        $registry->add(new SessionStartCommand($paths, $site, $workspace));
        $registry->add(new SessionApplyCommand($paths, $site, $workspace));
        $registry->add(new SessionDiscardCommand($paths, $site, $workspace));
        $registry->add(new SessionListCommand($paths, $workspace, $maintenance));
        $registry->add(new ContentStoreCommand($paths, $resolver, $contentLayout, $maintenance));
        $registry->add(new ContentRemoveCommand($paths, $resolver, $contentLayout));
        $registry->add(new ContentListCommand($paths, $resolver, $contentLayout));
        $registry->add(new ContentGcCommand($paths, $contentLayout, $maintenance));
        $registry->add(new TrashClearCommand($paths, $trashScanner, $maintenance));
        $registry->add(new SystemScanCommand($paths));
        $registry->add(new SystemCleanCommand($paths, $trashScanner, $maintenance, $observability));
        $registry->add(new BackupCreateCommand($paths, $site, $maintenance));
        $registry->add(new BackupRestoreCommand($paths, $site));
        $registry->add(new DbSchemaCommand($site, $db));
        $registry->add(new DbMethodsCommand($paths, $site));
        $registry->add(new DbDescribeCommand($paths, $site));
        $registry->add(new DbCallCommand($site, $db, $providerInvoker));
        $registry->add(new DbMutateCommand($site, $db, $providerInvoker));
        $registry->add(new DbMigrateCommand($paths, $db));
        $registry->add(new DataproviderAddMethodCommand($paths, $site));
        $healthCommand = new HealthCheckCommand($paths, $db, $observability);
        $alertCommand = new AlertNotifyCommand($paths, $observability);
        $registry->add($healthCommand);
        $registry->add($alertCommand);
        $registry->add(new MetricsSnapshotCommand($paths));
        $registry->add(new UserNewCommand($db));
        $registry->add(new ApiReflectCommand($paths));
        $registry->add(new MigratePageRulesCommand($paths, $site));
        $registry->add(new NewCommand($paths, $site, $writer));
        $registry->add(new MigrateSiteConfigCommand($paths, $writer));
        $registry->add(new StructureCheckCommand($structureChecker, $site));
        $registry->add(new StructureRepairCommand($paths, $site));
        $registry->add(new SiteScanCommand($paths, $site, $writer));
        $registry->add(new LangCheckCommand($paths));
        $registry->add(new LangDeriveCommand($paths));

        if ($db instanceof Connection) {
            $adminRepo = new AdminAuthRepository($db);
            $adminAuthService = new AdminAuthService($adminRepo);
            $registry->add(new AdminCreateCommand($adminAuthService));
            $registry->add(new AdminPasswordCommand($adminAuthService));
            $registry->add(new Admin2faDisableCommand($adminAuthService));
            $persona = new PersonaRepository($db);
            $registry->add(new AccountRequestCommand($persona, $alertCommand));
            $registry->add(new AccountApproveCommand($persona));
            $registry->add(new AccountSetPasswordCommand($persona));
            $registry->add(new MemberApproveCommand($persona));
            $registry->add(new InstallCreateCommand($paths, $persona));
            $registry->add(new InstallApproveCommand($persona));
            $registry->add(new InstallClaimCommand($persona));
            $registry->add(new BuildPruneCommand($paths, $persona));
        }

        $cronTasks = [
            'cleanup' => new SystemCleanCommand($paths, $trashScanner, $maintenance, $observability),
            'content_gc' => new ContentGcCommand($paths, $contentLayout, $maintenance),
            'backup' => new BackupCreateCommand($paths, $site, $maintenance),
            'structure' => new StructureCheckCommand($structureChecker, $site),
            'health' => $healthCommand,
        ];

        if (isset($persona)) {
            $cronTasks['build_prune'] = new BuildPruneCommand($paths, $persona);
        }

        $registry->add(new CronRunCommand($paths, $site, $maintenance, $alertCommand, $cronTasks));
        $registry->add(new ReportDailyCommand($paths, $observability, $healthCommand, $alertCommand));

        return $registry;
    }
}
