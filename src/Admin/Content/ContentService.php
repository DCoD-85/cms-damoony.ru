<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use Damoony\Core\Files\Paths;
use Damoony\Core\Settings\ProjectSettings;

/**
 * Фасад контент-админки: страницы, медиа, блоки, подсказки редактора.
 * Сама логика — в PageContentService / MediaLibrary / BlockService / EditorHints.
 */
final class ContentService
{
    private readonly PageContentService $pages;
    private readonly MediaLibrary $media;
    private readonly BlockService $blocks;
    private readonly EditorHints $hints;

    public function __construct(Paths $paths)
    {
        $contentPaths = new ContentPaths($paths);
        $backup = new SourceBackup($paths);
        $guard = new PhpSourceGuard();

        $this->pages = new PageContentService($paths, $contentPaths, $backup, $guard);
        $this->media = new MediaLibrary($paths);
        $this->blocks = new BlockService($paths, $contentPaths, $backup, $guard);
        $this->hints = new EditorHints($paths);
    }

    /**
     * @return list<array{path: string, title: string, url: string, editable: bool}>
     */
    public function pages(ProjectSettings $project, string $alias, string $lang): array
    {
        return $this->pages->pages($project, $alias, $lang);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function read(ProjectSettings $project, string $alias, string $path): array
    {
        return $this->pages->read($project, $alias, $path);
    }

    /**
     * @param list<array<string, mixed>> $blocks
     */
    public function save(ProjectSettings $project, string $alias, string $path, array $blocks): void
    {
        $this->pages->save($project, $alias, $path, $blocks);
    }

    public function readSource(ProjectSettings $project, string $alias, string $path): string
    {
        return $this->pages->readSource($project, $alias, $path);
    }

    public function saveSource(ProjectSettings $project, string $alias, string $path, string $code): void
    {
        $this->pages->saveSource($project, $alias, $path, $code);
    }

    /**
     * @return array{types: list<string>, fields: list<string>, methods: list<array{provider: string, name: string, params: list<string>}>}
     */
    public function hints(ProjectSettings $project, string $alias): array
    {
        return $this->hints->hints($project, $alias);
    }

    /**
     * @param array{tmp_name?: string, error?: int, size?: int, name?: string} $file
     *
     * @return array{url: string, file: string, width: int, height: int}
     */
    public function uploadMedia(ProjectSettings $project, string $alias, array $file, string $category = 'upload', string $alt = '', string $target = 'content'): array
    {
        return $this->media->upload($project, $alias, $file, $category, $alt, $target);
    }

    public function deleteMedia(ProjectSettings $project, string $alias, string $target, string $category, string $name): void
    {
        $this->media->delete($project, $alias, $target, $category, $name);
    }

    /**
     * @return list<array{url: string, absolute: string, category: string, file: string, name: string, target: string, size: int, alt: string}>
     */
    public function media(ProjectSettings $project, string $alias): array
    {
        return $this->media->all($project, $alias);
    }

    /**
     * @return list<array{scope: string, name: string, enabled: bool, file: string}>
     */
    public function blocks(ProjectSettings $project, string $alias): array
    {
        return $this->blocks->blocks($project, $alias);
    }

    public function toggleBlock(ProjectSettings $project, string $alias, string $scope, string $name, bool $enabled): void
    {
        $this->blocks->toggle($project, $alias, $scope, $name, $enabled);
    }

    /**
     * @return array{blocks: list<array<string, mixed>>, source: string, editable: bool}
     */
    public function readBlock(ProjectSettings $project, string $alias, string $scope, string $name): array
    {
        return $this->blocks->read($project, $alias, $scope, $name);
    }

    /**
     * @param list<array<string, mixed>> $blocks
     */
    public function saveBlock(ProjectSettings $project, string $alias, string $scope, string $name, array $blocks): void
    {
        $this->blocks->save($project, $alias, $scope, $name, $blocks);
    }

    public function saveBlockSource(ProjectSettings $project, string $alias, string $scope, string $name, string $code): void
    {
        $this->blocks->saveSource($project, $alias, $scope, $name, $code);
    }

    public function previewUrl(ProjectSettings $project, string $alias, string $path, string $lang): string
    {
        return $this->pages->previewUrl($project, $alias, $path, $lang);
    }
}
