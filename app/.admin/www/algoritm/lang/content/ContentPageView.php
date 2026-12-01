<?php

declare(strict_types=1);

namespace admin_server\www;

use Damoony\Admin\Content\ContentService;
use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;
use Damoony\Core\Settings\SiteConfig;
use Damoony\UI\Builder;
use Damoony\UI\Node;

/**
 * Рендер страницы «Контент» админки: дерево страниц, редактор, медиа, загрузка.
 */
final class ContentPageView
{
    /**
     * @param list<array{path: string, title: string, url: string, editable: bool}> $pages
     * @param array{path: string, title: string, url: string, editable: bool}|null $page
     * @param list<array<string, mixed>> $blocks
     */
    public function render(
        ContentService $service,
        SiteConfig $site,
        Paths $paths,
        ProjectSettings $project,
        string $alias,
        string $lang,
        array $pages,
        string $path,
        ?array $page,
        array $blocks,
        ?string $source,
        bool $sourceMode,
        bool $editable,
        string $csrf,
        ?string $message,
        ?string $error,
        string $role,
    ): Node {
        $wrap = Builder::div('admin-box content-admin');
        $wrap->append(Builder::h(1)->content('Контент'));

        $help = Builder::el('details', ['class' => 'content-help']);
        $help->append(Builder::el('summary')->content('Как использовать'));
        $help->append(Builder::el('pre')->content(
            '[{"type":"h1","content":"Заголовок"},'
            . '{"type":"text","content":"Текст страницы"},'
            . '{"type":"button","content":"Купить","url":"/ru/contact/","class":"btn"}]',
        ));
        $help->append(Builder::p()->content('Корень / — редирект. Контент главной редактируйте по пути lang.'));
        $wrap->append($help);

        if ($message !== null) {
            $wrap->append(Builder::p('admin-toast is-success')->content($message));
        }
        if ($error !== null) {
            $wrap->append(Builder::p('admin-toast is-error')->content($error));
        }

        if ($role === 'superadmin') {
            $tabs = Builder::div('content-tabs');
            foreach ($site->projects() as $key => $item) {
                if ($key === 'admin') {
                    continue;
                }
                $active = $key === $project->key ? ' is-active' : '';
                $tabs->append(Builder::a('/' . $lang . '/content/?project=' . urlencode((string) $key), 'content-tab' . $active)->content((string) $key));
            }
            $wrap->append($tabs);
        }

        $aliases = Builder::div('content-tabs');
        foreach ($project->aliasNames() as $name) {
            $active = $name === $alias ? ' is-active' : '';
            $aliases->append(Builder::a(
                '/' . $lang . '/content/?project=' . urlencode($project->key) . '&alias=' . urlencode($name),
                'content-tab' . $active,
            )->content($name));
        }
        $wrap->append($aliases);

        $layout = Builder::div('content-layout');
        $tree = Builder::div('content-tree');
        foreach ($pages as $item) {
            $target = '/' . $lang . '/content/?project=' . urlencode($project->key)
                . '&alias=' . urlencode($alias) . '&path=' . urlencode($item['path']);
            $tree->append(Builder::a($target, $item['title'], 'content-page' . ($item['path'] === $path ? ' is-active' : '')));
        }
        $layout->append($tree);

        $main = Builder::div('content-main');
        if ($page !== null) {
            $main->append(Builder::h(2)->content('/' . $path . '/'));
            $preview = $service->previewUrl($project, $alias, $path, $lang);
            if ($preview !== '') {
                $link = Builder::a($preview, 'Открыть страницу', 'content-preview-link');
                $link->attrs()->add('target', '_blank');
                $link->attrs()->add('rel', 'noopener');
                $main->append($link);
            }

            if ($sourceMode) {
                $main->append(Builder::p('admin-warning')->content(
                    'PHP-код страницы. Сохранение только superadmin, с бэкапом в var/backups/content.',
                ));
            }

            $main->append($this->editorToolbar($service->hints($project, $alias), $sourceMode));
            if ($editable || $sourceMode) {
                $form = Builder::form();
                $form->wrapper()->attrs()->classAdd('content-form');
                $form->attrs()->add('method', 'POST');
                $form->attrs()->add('action', '/' . $lang . '/content/');
                $form->append(Builder::input('hidden', '_csrf', $csrf));
                $form->append(Builder::input('hidden', 'project', $project->key));
                $form->append(Builder::input('hidden', 'alias', $alias));
                $form->append(Builder::input('hidden', 'path', $path));
                $form->append(Builder::input('hidden', 'mode', $sourceMode ? 'source' : 'json'));

                $textarea = Builder::el('textarea');
                $textarea->attrs()->add('id', 'content-editor');
                $textarea->attrs()->add('data-mode', $sourceMode ? 'php' : 'json');
                $textarea->attrs()->add('data-hints', (string) json_encode($service->hints($project, $alias), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $textarea->attrs()->add('name', $sourceMode ? 'code' : 'blocks');
                $textarea->attrs()->classAdd('content-editor-text');
                $value = $sourceMode
                    ? (string) $source
                    : (string) (json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?: '[]');
                $textarea->content($value);
                $form->append($textarea);
                $form->append(Builder::button('Сохранить'));
                $main->append($form);

                $media = $service->media($project, $alias);
                $mediaBox = Builder::el('details', ['class' => 'content-media']);
                $mediaBox->append(Builder::el('summary')->content('Медиа (' . count($media) . ')'));
                if ($media === []) {
                    $mediaBox->append(Builder::p()->content('Файлов пока нет.'));
                } else {
                    $mediaList = Builder::ul('content-media-list');
                    foreach ($media as $item) {
                        $li = Builder::li();
                        $li->append(Builder::span()->content($item['file'] . ' · ' . round($item['size'] / 1024) . ' KB'));
                        $use = Builder::button('', 'button', 'ui-btn');
                        $use->attrs()->add('type', 'button');
                        $use->attrs()->add('data-media-url', $item['url']);
                        $use->content('Вставить URL');
                        $li->append($use);

                        $del = Builder::form();
                        $del->wrapper()->attrs()->classAdd('content-delete');
                        $del->attrs()->add('method', 'POST');
                        $del->attrs()->add('action', '/' . $lang . '/content/?project=' . urlencode($project->key) . '&alias=' . urlencode($alias) . '&path=' . urlencode($path));
                        $del->attrs()->add('data-no-ajax', '1');
                        $del->append(Builder::input('hidden', '_csrf', $csrf));
                        $del->append(Builder::input('hidden', 'op', 'delete'));
                        $del->append(Builder::input('hidden', 'project', $project->key));
                        $del->append(Builder::input('hidden', 'alias', $alias));
                        $del->append(Builder::input('hidden', 'path', $path));
                        $del->append(Builder::input('hidden', 'target', $item['target']));
                        $del->append(Builder::input('hidden', 'category', $item['category']));
                        $del->append(Builder::input('hidden', 'name', $item['name']));
                        $deleteButton = Builder::button('', 'submit', 'ui-btn');
                        $deleteButton->attrs()->add('onclick', "return confirm('Удалить файл?')");
                        $deleteButton->content('Удалить');
                        $del->append($deleteButton);
                        $li->append($del);

                        $mediaList->append($li);
                    }
                    $mediaBox->append($mediaList);
                }
                $upload = Builder::form();
                $upload->wrapper()->attrs()->classAdd('content-upload');
                $upload->attrs()->add('method', 'POST');
                $upload->attrs()->add('action', '/' . $lang . '/content/?project=' . urlencode($project->key) . '&alias=' . urlencode($alias) . '&path=' . urlencode($path));
                $upload->attrs()->add('enctype', 'multipart/form-data');
                $upload->attrs()->add('data-no-ajax', '1');
                $upload->append(Builder::input('hidden', '_csrf', $csrf));
                $upload->append(Builder::input('hidden', 'op', 'upload'));
                $upload->append(Builder::input('hidden', 'project', $project->key));
                $upload->append(Builder::input('hidden', 'alias', $alias));
                $upload->append(Builder::input('hidden', 'path', $path));

                $targetSelect = Builder::select('target');
                $targetSelect->append(Builder::option('content', 'Контент'));
                $skinRoot = $paths->root() . '/www/media/' . $project->folder . '/' . $alias . '/skin';
                foreach (glob($skinRoot . '/*', GLOB_ONLYDIR) ?: [] as $skinDir) {
                    $skinName = basename($skinDir);
                    if (preg_match('/^[a-z][a-z0-9_-]*$/', $skinName) === 1) {
                        $targetSelect->append(Builder::option('skin:' . $skinName, 'Скин: ' . $skinName));
                    }
                }
                $upload->append($targetSelect);
                $upload->append(Builder::el('input', ['type' => 'file', 'name' => 'media']));
                $upload->append(Builder::input('text', 'alt'));
                $upload->append(Builder::button('Загрузить'));
                $mediaBox->append($upload);
                $main->append($mediaBox);
            } else {
                $main->append(Builder::p('admin-warning')->content('Страница доступна только для просмотра.'));
            }
        } else {
            $main->append(Builder::p()->content('Выберите страницу слева.'));
        }
        $layout->append($main);
        $wrap->append($layout);

        return $wrap;
    }

    /**
     * @param array{types: list<string>, fields: list<string>, methods: list<array{provider: string, name: string, params: list<string>}>} $hints
     */
    private function editorToolbar(array $hints, bool $php): Node
    {
        $bar = Builder::div('content-toolbar');

        if (!$php) {
            $select = Builder::el('select', ['id' => 'content-insert-block']);
            foreach ($hints['types'] as $type) {
                $option = Builder::el('option');
                $option->attrs()->add('value', $type);
                $option->content($type);
                $select->append($option);
            }
            $bar->append($select);
            $insert = Builder::button('', 'button', 'ui-btn');
            $insert->attrs()->add('data-insert-block', '1');
            $insert->attrs()->add('type', 'button');
            $insert->content('Вставить блок');
            $bar->append($insert);
        } else {
            $select = Builder::el('select', ['id' => 'content-insert-method']);
            $seen = [];
            foreach ($hints['methods'] as $method) {
                if (isset($seen[$method['name']])) {
                    continue;
                }
                $seen[$method['name']] = true;
                $option = Builder::el('option');
                $option->attrs()->add('value', $method['name']);
                $option->content($method['provider'] . '::' . $method['name']);
                $select->append($option);
            }
            $bar->append($select);
            $insert = Builder::button('', 'button', 'ui-btn');
            $insert->attrs()->add('data-insert-method', '1');
            $insert->attrs()->add('type', 'button');
            $insert->content('Вставить метод');
            $bar->append($insert);
        }

        return $bar;
    }
}
