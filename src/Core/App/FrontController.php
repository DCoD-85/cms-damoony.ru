<?php

declare(strict_types=1);

namespace Damoony\Core\App;

use Damoony\Core\Domain\DomainResolverInterface;
use Damoony\Core\Error\ErrorPage;
use Damoony\Core\Files\Paths;
use Damoony\Core\Http\Request;
use Damoony\Core\Http\Response;
use Damoony\Core\I18n\LanguageNegotiator;
use Damoony\Core\I18n\Translator;
use Damoony\Core\Module\AccessPolicyProviderInterface;
use Damoony\Core\Module\EntryPointInterface;
use Damoony\Core\Module\ModuleRegistry;
use Damoony\Core\Module\PageModuleInterface;
use Damoony\Core\Module\RequestGuardInterface;
use Damoony\Core\Observability\Metrics;
use Damoony\Core\Routing\RouterInterface;
use Damoony\Core\Security\Csrf;
use Damoony\Core\Settings\SiteConfig;
use Damoony\Data\Admin\AdminAuthService;
use Damoony\Data\Auth\AuthInterface;
use Damoony\Data\Db\Connection;
use Damoony\Data\Persona\PersonaAuth;
use Damoony\Data\Persona\PersonaBridge;
use Damoony\Data\Persona\PersonaRepository;
use Damoony\UI\Meta;
use Damoony\UI\Region\RegionContext;
use Damoony\UI\Url\SiteUrlBuilder;
use Psr\Container\ContainerInterface;

final class FrontController
{
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly PageHandlerInterface $pages,
    ) {
    }

    public function handle(
        Request $request,
        ?string $sessionId = null,
        ?string $aliasOverride = null,
        ?string $adminRole = null,
        ?\Damoony\Core\Domain\DomainContext $adminDomainContext = null,
        ?object $authOverride = null,
    ): Response {
        $resolver = $this->container->get(DomainResolverInterface::class);
        if (!$resolver instanceof DomainResolverInterface) {
            throw new \RuntimeException('DomainResolverInterface expected');
        }

        $host = '';
        if ($adminDomainContext !== null) {
            $domain = $adminDomainContext;
        } else {
            $host = (string) ($request->header('host') ?? $request->server['SERVER_NAME'] ?? '');
            $domain = $resolver->resolve($host);
        }

        if ($aliasOverride !== null && $aliasOverride !== '' && $aliasOverride !== $domain->allias) {
            $domain = $domain->withAllias($aliasOverride);
        }

        $modules = $this->container->has(ModuleRegistry::class) ? $this->container->get(ModuleRegistry::class) : null;
        $moduleRoute = null;
        $routePath = $request->path;

        // Модуль сам объявляет mount и страницы; ядро только спрашивает политику.
        if ($modules instanceof ModuleRegistry && $adminRole === null) {
            $moduleMatch = $modules->match($request->path);
            if ($moduleMatch !== null) {
                $module = $moduleMatch->module;
                if (!$module instanceof PageModuleInterface || !$module instanceof AccessPolicyProviderInterface) {
                    return ErrorPage::notFound($domain->language);
                }
                if (!$module->accessPolicy()->allows($request)) {
                    return ErrorPage::forbidden($domain->language);
                }

                if ($module instanceof RequestGuardInterface) {
                    $guard = $module->guard($request, $moduleMatch->remainder);
                    if ($guard !== null) {
                        return $guard;
                    }
                }

                $route = $module->resolvePage($moduleMatch->remainder);
                if ($route === null) {
                    return ErrorPage::notFound($domain->language);
                }

                $moduleRoute = $route;
                $routePath = $route->path;
                $adminRole = $route->role;

                // Контекст — основной проект сервера (для языка/схемы/путей).
                $siteConfig = $this->container->has(SiteConfig::class) ? $this->container->get(SiteConfig::class) : null;
                $primary = $siteConfig instanceof SiteConfig ? ($siteConfig->projectKeys()[0] ?? null) : null;
                if ($primary !== null) {
                    $domain = $resolver->resolve($primary);
                }
            }
        }

        // Заход на IP сервера: модуль может указать свой вход.
        if ($moduleRoute === null && filter_var($host, FILTER_VALIDATE_IP) !== false && $request->path === '/') {
            if ($modules instanceof ModuleRegistry) {
                foreach ($modules->all() as $module) {
                    if ($module instanceof EntryPointInterface) {
                        $entry = $module->entryPathForHost($host);
                        if ($entry !== null) {
                            return Response::redirect($entry, 302);
                        }
                    }
                }
            }
        }

        Metrics::setContext($domain->real, $domain->allias);

        // O12: Если домен/поддомен не зарегистрирован в конфиге -> 404
        if ($domain->real === $host && $domain->allias === '') {
            return ErrorPage::notFound($domain->language);
        }

        // Канонический слэш: /ru -> /ru/ (только корень языка)
        if (preg_match('#^/[a-z]{2}$#', $request->path) === 1) {
            return Response::redirect($request->path . '/', 301);
        }

        // Показываем заглушку только для публичного сайта (не для админки)
        if ($adminRole === null && !$domain->available && !str_starts_with($request->path, '/admin')) {
            $paths = $this->container->has(Paths::class) ? $this->container->get(Paths::class) : null;

            if ($paths instanceof Paths) {
                $stubName = $domain->stub ?: 'maintenance';
                $stubFile = rtrim($paths->root(), '/') . '/stubs/' . $stubName . '.html';

                if (is_file($stubFile)) {
                    return Response::html((string) file_get_contents($stubFile), 503);
                }
            }
            return ErrorPage::maintenance($domain->language);
        }

        $router = $this->container->get(RouterInterface::class);
        if (!$router instanceof RouterInterface) {
            throw new \RuntimeException('RouterInterface expected');
        }

        $match = $router->match($routePath, $domain, $sessionId, $moduleRoute?->pagesRoot);
        if (!$match->found) {
            return $match->code === 403
                ? ErrorPage::forbidden($domain->language)
                : ErrorPage::notFound($domain->language);
        }

        if ($authOverride instanceof AuthInterface) {
            $auth = $authOverride;
        } else {
            $auth = $this->container->get(AuthInterface::class);
        }
        $csrf = $this->container->get(Csrf::class);
        if (!$csrf instanceof Csrf) {
            throw new \RuntimeException('Csrf expected');
        }

        $paths = $this->container->get(Paths::class);
        if (!$paths instanceof Paths) {
            throw new \RuntimeException('Paths expected');
        }

        $siteConfig = $this->container->has(\Damoony\Core\Settings\SiteConfig::class)
            ? $this->container->get(\Damoony\Core\Settings\SiteConfig::class) : null;

        // O11: Определяем язык (URL -> Cookie -> Конфиг)
        if (isset($match->args['lang'])) {
            $lang = (string) $match->args['lang'];
            if (!in_array($lang, $domain->supportedLanguages, true)) {
                return ErrorPage::notFound($domain->language);
            }
        } else {
            $negotiator = new LanguageNegotiator($domain->supportedLanguages, $domain->language);
            $lang = $negotiator->resolve($request, $domain);
        }

        $fallbackOrNull = null;

        $sources = [];
        $sources[] = $paths->i18nGlobal($domain->real);
        $sources[] = $paths->i18nLocal($domain->real, $domain->allias);

        $translator = new Translator($lang, $fallbackOrNull, $paths->lang(), $sources);

        $host = (string) ($request->header('host') ?? $request->server['SERVER_NAME'] ?? '');

        $langStrategy = 'path';
        if (isset($request->query['lang'])) {
            $langStrategy = 'query';
        } elseif ($request->path === '/' || !preg_match('#^/[a-z]{2}(/|$)#', $request->path)) {
            $langStrategy = 'cookie'; // default if not in path
        }

        $basePath = '';

        $currentPath = $request->path;
        if ($langStrategy === 'path') {
            $currentPath = (string) preg_replace('#^/[a-z]{2}(/|$)#', '/', $currentPath);
        }

        $requestContext = new \Damoony\Core\App\RequestContext(
            request: $request,
            domain: $domain,
            lang: $lang,
            langStrategy: $langStrategy,
            basePath: $basePath,
            host: $host,
            currentPath: $currentPath,
        );

        $urlBuilder = new SiteUrlBuilder($requestContext);

        $meta = new Meta();
        $session = $this->container->has(\Damoony\Core\Session\SessionInterface::class)
            ? $this->container->get(\Damoony\Core\Session\SessionInterface::class) : null;
        $flash = $session instanceof \Damoony\Core\Session\SessionInterface
            ? new \Damoony\Core\Flash($session) : null;

        $persona = null;
        $personaAuth = null;

        $db = $this->container->has(\Damoony\Data\Db\Connection::class)
            ? $this->container->get(\Damoony\Data\Db\Connection::class) : null;

        if ($db instanceof Connection) {
            $persona = new PersonaRepository($db);
            if ($session instanceof \Damoony\Core\Session\SessionInterface) {
                $personaAuth = new PersonaAuth($session, $persona, $db);
                new PersonaBridge($db, $session, $persona)->sync($domain->allias);
            }
        }

        $context = new RegionContext($request, $domain, $meta, [
            'paths' => $paths,
            'site_config' => $siteConfig,
            'auth' => $auth,
            'csrf' => $csrf,
            'i18n' => $translator,
            'session_id' => $sessionId,
            'session' => $session,
            'clock' => $this->container->has(\Damoony\Core\Time\Clock::class)
                ? $this->container->get(\Damoony\Core\Time\Clock::class)
                : new \Damoony\Core\Time\SystemClock(),
            'url' => $urlBuilder,
            'routing' => $requestContext,
            'flash' => $flash,
            'db' => $db,
            'persona' => $persona,
            'admin_auth' => $this->container->has(AdminAuthService::class) ? $this->container->get(AdminAuthService::class) : null,
            'admin_access' => $this->container->has(\Damoony\Modules\AuthAdmin\AdminAccess::class) ? $this->container->get(\Damoony\Modules\AuthAdmin\AdminAccess::class) : null,
            'persona_auth' => $personaAuth,
        ]);

        return $this->pages->handle($match, $context, $moduleRoute);
    }
}
