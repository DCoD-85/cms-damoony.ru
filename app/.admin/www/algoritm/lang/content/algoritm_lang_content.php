<?php

declare(strict_types=1);

namespace admin_server\www;

use Damoony\Admin\Content\ContentService;
use Damoony\Admin\Page\AdminPage;
use Damoony\Admin\Policy\AdminPolicy;
use Damoony\Core\Files\Paths;
use Damoony\Core\Http\Response;
use Damoony\Core\Settings\ProjectSettings;
use Damoony\Core\Settings\SiteConfig;
use Damoony\UI\Node;
use RuntimeException;

require_once __DIR__ . '/ContentPageView.php';

final class algoritm_lang_content extends AdminPage
{
    protected function content(): Node|Response|null
    {
        $session = $this->adminSession();
        $site = $this->context->service('site_config');
        $paths = $this->context->service('paths');
        if ($session === null || !$site instanceof SiteConfig || !$paths instanceof Paths) {
            return Response::notFound();
        }

        $lang = $this->context->domain->language;
        $service = new ContentService($paths);
        $project = $this->resolveProject($site, $session);
        if ($project === null) {
            return Response::notFound();
        }

        $alias = (string) ($this->context->request->query('alias') ?? '');
        if (!$project->hasAlias($alias)) {
            $alias = $project->defaultAlias !== '' ? $project->defaultAlias : 'www';
        }

        $pages = $service->pages($project, $alias, $lang);
        $path = (string) ($this->context->request->query('path') ?? '');
        $path = $this->selectPath($pages, $path, $session['role'] === 'superadmin');

        $message = null;
        $error = null;
        $blocks = [];
        $source = null;

        if ($this->isPost() && $this->csrfValid()) {
            $postProject = $site->project((string) $this->context->request->post('project'));
            $postAlias = (string) $this->context->request->post('alias');
            $postPath = (string) $this->context->request->post('path');
            $mode = (string) $this->context->request->post('mode');

            if ((string) $this->context->request->post('op') === 'delete') {
                if ($postProject !== null
                    && AdminPolicy::allows($session, AdminPolicy::CONTENT_EDIT, $postProject->key)
                    && $postProject->hasAlias($postAlias)
                ) {
                    try {
                        $service->deleteMedia(
                            $postProject,
                            $postAlias,
                            (string) $this->context->request->post('target'),
                            (string) $this->context->request->post('category'),
                            (string) $this->context->request->post('name'),
                        );
                        $this->auditAction($session, 'content.media.deleted', $postProject->key . ':' . $postAlias);
                        $message = 'Файл удалён';
                    } catch (RuntimeException $e) {
                        $error = $e->getMessage();
                    }
                } else {
                    $error = 'Недостаточно прав';
                }
            }

            if ((string) $this->context->request->post('op') === 'upload') {
                if ($postProject !== null
                    && AdminPolicy::allows($session, AdminPolicy::CONTENT_EDIT, $postProject->key)
                    && $postProject->hasAlias($postAlias)
                ) {
                    try {
                        $files = $_FILES['media'] ?? null;
                        if (!is_array($files)) {
                            throw new RuntimeException('Файл не выбран');
                        }
                        /** @var array{tmp_name?: string, error?: int, size?: int, name?: string} $files */
                        $service->uploadMedia($postProject, $postAlias, $files, 'upload', (string) $this->context->request->post('alt'), (string) $this->context->request->post('target'));
                        $this->auditAction($session, 'content.media.uploaded', $postProject->key . ':' . $postAlias);
                        $message = 'Файл загружен';
                        $project = $postProject;
                        $alias = $postAlias;
                        $path = $postPath;
                        $pages = $service->pages($project, $alias, $lang);
                    } catch (RuntimeException $e) {
                        $error = $e->getMessage();
                    }
                } else {
                    $error = 'Недостаточно прав';
                }
            }

            if (!in_array((string) $this->context->request->post('op'), ['upload', 'delete'], true)
                && $postProject !== null
                && AdminPolicy::allows($session, AdminPolicy::CONTENT_EDIT, $postProject->key)
                && $postProject->hasAlias($postAlias)
                && $postPath !== ''
            ) {
                try {
                    if ($mode === 'source') {
                        if ($session['role'] !== 'superadmin') {
                            throw new RuntimeException('PHP-редактор доступен только superadmin');
                        }
                        $service->saveSource($postProject, $postAlias, $postPath, (string) $this->context->request->post('code'));
                        $this->auditAction($session, 'content.page.source', $postProject->key . ':' . $postAlias . ':' . $postPath);
                    } else {
                        $decoded = json_decode((string) $this->context->request->post('blocks'), true);
                        if (!is_array($decoded) || !array_is_list($decoded)) {
                            throw new RuntimeException('Ожидается JSON-массив блоков');
                        }
                        $service->save($postProject, $postAlias, $postPath, $decoded);
                        $this->auditAction($session, 'content.page.saved', $postProject->key . ':' . $postAlias . ':' . $postPath);
                    }
                    $message = 'Сохранено';
                    $project = $postProject;
                    $alias = $postAlias;
                    $path = $postPath;
                    $pages = $service->pages($project, $alias, $lang);
                } catch (RuntimeException $e) {
                    $error = $e->getMessage();
                }
            } elseif (!in_array((string) $this->context->request->post('op'), ['upload', 'delete'], true)) {
                $error = 'Недостаточно прав или неверная страница';
            }
        }

        $page = $this->findPage($pages, $path);
        $editable = $page !== null && $page['editable'];
        $sourceMode = $page !== null && !$editable && $session['role'] === 'superadmin';

        if ($page !== null) {
            try {
                if ($editable) {
                    $blocks = $service->read($project, $alias, $path);
                } elseif ($sourceMode) {
                    $source = $service->readSource($project, $alias, $path);
                }
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        $csrf = $this->csrfToken();
        $view = new ContentPageView();

        return $view->render(
            $service,
            $site,
            $paths,
            $project,
            $alias,
            $lang,
            $pages,
            $path,
            $page,
            $blocks,
            $source,
            $sourceMode,
            $editable,
            $csrf,
            $message,
            $error,
            (string) $session['role'],
        );
    }

    private function selectPath(array $pages, string $path, bool $superadmin): string
    {
        if ($path !== '' && $this->findPage($pages, $path) !== null) {
            return $path;
        }

        foreach ($pages as $page) {
            if ($page['editable']) {
                return $page['path'];
            }
        }
        if ($superadmin) {
            foreach ($pages as $page) {
                if ($page['path'] !== '') {
                    return $page['path'];
                }
            }
        }

        return '';
    }

    /**
     * @param list<array{path: string, title: string, url: string, editable: bool}> $pages
     *
     * @return array{path: string, title: string, url: string, editable: bool}|null
     */
    private function findPage(array $pages, string $path): ?array
    {
        foreach ($pages as $page) {
            if ($page['path'] === $path) {
                return $page;
            }
        }

        return null;
    }


    private function resolveProject(SiteConfig $site, array $session): ?ProjectSettings
    {
        $requested = (string) ($this->context->request->query('project') ?? '');
        if ($session['role'] === 'domainadmin') {
            $requested = (string) $session['scope'];
        }

        if ($requested !== '') {
            $project = $site->projectByHost($requested);
            if ($project !== null && AdminPolicy::allows($session, AdminPolicy::CONTENT_EDIT, $project->key)) {
                return $project;
            }
        }

        foreach ($site->projects() as $key => $project) {
            if ($key !== 'admin' && AdminPolicy::allows($session, AdminPolicy::CONTENT_EDIT, $project->key)) {
                return $project;
            }
        }

        return null;
    }
}
