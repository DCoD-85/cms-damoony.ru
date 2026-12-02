<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Application;
use Damoony\Core\Config;
use Damoony\Core\Container;
use Damoony\Core\Domain\DomainResolverInterface;
use Damoony\Core\Domain\SiteDomainResolver;
use Damoony\Core\Env;
use Damoony\Core\Error\ErrorPage;
use Damoony\Core\ErrorHandler;
use Damoony\Core\Files\Paths;
use Damoony\Core\Logger;
use Damoony\Core\Module\ModuleRegistry;
use Damoony\Core\Routing\FileRouter;
use Damoony\Core\Routing\RouterInterface;
use Damoony\Core\Routing\RulesMatcher;
use Damoony\Core\Security\Csrf;
use Damoony\Core\Session\NativeSession;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Time\Clock;
use Damoony\Core\Time\SystemClock;
use Damoony\Data\Admin\AdminAuthRepository;
use Damoony\Data\Admin\AdminAuthService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Auth\DbAuth;
use Damoony\Data\Db\Connection;
use Damoony\Modules\AuthAdmin\AdminAccess;

final class AppFactory
{
    public static function create(string $root, ?Env $env = null): Application
    {
        $env ??= Env::fromServer();
        $configFile = $root . '/config/engine.config';
        $siteFile = $root . '/config/site.config';

        $config = is_file($configFile) ? Config::fromFile($configFile) : Config::fromArray([]);
        $siteConfig = is_file($siteFile)
            ? SiteConfig::fromFile($siteFile)
            : SiteConfig::fromArray(['domains_app' => []]);

        $container = new Container();
        $logger = new Logger(null, $env);
        $errorHandler = new ErrorHandler($logger, $env);

        $container->setInstance(Env::class, $env);
        $container->setInstance(Config::class, $config);
        $container->setInstance(SiteConfig::class, $siteConfig);
        $container->setInstance(Clock::class, new SystemClock());
        $container->setInstance(AdminAccess::class, AdminAccess::fromConfig($config));

        ErrorPage::bootstrap(
            fallback: '',
            langDir: $root . '/lang',
        );
        $container->setInstance('logger', $logger);
        $container->setInstance('errorHandler', $errorHandler);
        $container->setInstance(Paths::class, new Paths($root));

        // БД (из engine.config)
        $dbConfig = $config->getByKey(['db'], []);
        if (!is_array($dbConfig) || $dbConfig === []) {
            $dbConfig = [
                'driver' => 'sqlite',
                'path' => $root . '/var/damoony.db',
            ];
        } else {
            if (($dbConfig['driver'] ?? '') === 'sqlite' && isset($dbConfig['path'])) {
                $path = (string) $dbConfig['path'];
                if (!str_starts_with($path, '/') && !preg_match('/^[a-zA-Z]:[\\\\\/]/', $path)) {
                    $dbConfig['path'] = $root . '/' . ltrim($path, '/\\');
                }
            }
        }
        $db = new Connection($dbConfig);
        $container->setInstance(Connection::class, $db);

        $adminAuth = new AdminAuthService(new AdminAuthRepository($db));
        $container->setInstance(AdminAuthService::class, $adminAuth);
        $container->setInstance(ModuleRegistry::class, new ModuleRegistry([]));

        // Сессия, авторизация, CSRF
        $sessionDomain = (string) $config->getByKey(['security', 'session_domain'], '');
        $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $httpHost = explode(':', $httpHost, 2)[0];
        if ($httpHost === 'localhost' || str_ends_with($httpHost, '.localhost')) {
            // Для локальных *.localhost cookie должна быть host-only,
            // иначе браузер не отправит её на этот домен.
            $sessionDomain = '';
        }
        $session = new NativeSession('SITE_SESSID', ($_SERVER['HTTPS'] ?? '') === 'on', 'Lax', $sessionDomain);
        $session->start();
        $container->setInstance(\Damoony\Core\Session\SessionInterface::class, $session);
        $container->setInstance(AuthInterface::class, new DbAuth($db, $session));
        $container->setInstance(Csrf::class, new Csrf($session));

        $container->set(
            DomainResolverInterface::class,
            fn (): DomainResolverInterface => new SiteDomainResolver(
                $siteConfig,
                $container->get(Paths::class),
            ),
        );

        $container->set(
            RouterInterface::class,
            fn () => new FileRouter($root, new RulesMatcher()),
        );

        $container->set(
            PageHandlerInterface::class,
            function (Container $c) use ($root): PageHandlerInterface {
                $resolver = $c->get(DomainResolverInterface::class);
                if (!$resolver instanceof DomainResolverInterface) {
                    throw new \RuntimeException('DomainResolverInterface expected');
                }
                return new PageHandler($root, $resolver);
            },
        );

        $container->set(
            Application::class,
            fn (Container $c) => new Application($c, $env, $config, $logger, $errorHandler),
        );

        $app = $container->get(Application::class);
        if (!$app instanceof Application) {
            throw new \RuntimeException('Application expected');
        }
        $app->boot();

        return $app;
    }
}
