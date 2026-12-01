<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Core\Settings;

use Damoony\Core\Settings\SiteConfig;
use Damoony\Core\Settings\UnknownProjectException;
use RuntimeException;

final class ValidateSiteConfigTest extends SiteConfigTestCase
{
    public function testRequireProjectThrowsForUnknown(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('не найден в domains_app');
        $site->requireProject('nope.ru');
    }

    public function testRejectsInvalidScheme(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['scheme'] = 'Bad-Scheme';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('scheme недопустим');
        SiteConfig::fromArray($data);
    }

    public function testRejectsInvalidProjectLangs(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['langs'] = ['ru', 'EN'];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('недопустимый код языка');
        SiteConfig::fromArray($data);
    }

    public function testRejectsInvalidStoragePrefix(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['aliases_storage'] = [
            'www' => ['db' => 'main', 'prefix' => 'bad-prefix'],
        ];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('prefix недопустим');
        SiteConfig::fromArray($data);
    }

    public function testRejectsInvalidAliasStub(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['aliases']['www']['stub'] = 'bad stub';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('stub недопустим');
        SiteConfig::fromArray($data);
    }

    public function testResolveThrowsForUnknown(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        $this->expectException(UnknownProjectException::class);
        $this->expectExceptionMessage('не найден в domains_app');
        $site->resolve('nope.ru');
    }

    public function testRejectsLegacyTopLevelAlliases(): void
    {
        $data = self::validConfig();
        $data['alliases'] = ['damoony.ru' => ['www' => ['available' => true]]];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('устаревший ключ alliases');
        SiteConfig::fromArray($data);
    }

    public function testRejectsDuplicateHostBetweenProjects(): void
    {
        $data = self::validConfig();
        $data['domains_app']['admin'] = [
            'folder' => 'admin',
            'namespace' => 'admin',
            'mirrors' => ['damoony.ru' => ['available' => true]],
        ];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('уже принадлежит проекту');
        SiteConfig::fromArray($data);
    }

    public function testRejectsFolderTraversal(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['folder'] = '../etc';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('folder недопустим');
        SiteConfig::fromArray($data);
    }

    public function testRejectsAbsoluteFolder(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['folder'] = '/app/damoony.ru';

        $this->expectException(RuntimeException::class);
        SiteConfig::fromArray($data);
    }

    public function testRejectsMissingNamespace(): void
    {
        $data = self::validConfig();
        unset($data['domains_app']['damoony.ru']['namespace']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('namespace недопустим');
        SiteConfig::fromArray($data);
    }

    public function testRejectsInvalidNamespace(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['namespace'] = 'Damoony-Ru';

        $this->expectException(RuntimeException::class);
        SiteConfig::fromArray($data);
    }

    public function testRejectsHostWithoutTld(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['mirrors']['admin'] = ['available' => true];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('недопустимый хост');
        SiteConfig::fromArray($data);
    }

    public function testRejectsMissingDomainsApp(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('отсутствует domains_app');
        SiteConfig::fromArray([]);
    }

    public function testRejectsOldSchema(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('domains_app');
        SiteConfig::fromArray([
            'domains_real' => ['example.ru' => 'example.ru'],
            'domains_mirrors' => ['example.ru' => 'example.ru'],
        ]);
    }

    public function testRejectsInvalidJson(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('некорректный JSON');
        SiteConfig::fromJson('{not json');
    }

    public function testRejectsTrailingCommaJson(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('некорректный JSON');
        SiteConfig::fromJson('{"domains_app": {"a.ru": {}},}');
    }

    public function testFromFileThrowsWhenMissing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('не найден');
        SiteConfig::fromFile(__DIR__ . '/does-not-exist.config');
    }
}
