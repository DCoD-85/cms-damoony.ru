<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Core\Settings;

use Damoony\Core\Settings\SiteConfig;

final class SiteConfigTest extends SiteConfigTestCase
{
    public function testParsesProject(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        self::assertSame(['damoony.ru'], $site->projectKeys());
        self::assertTrue($site->has('damoony.ru'));
        self::assertFalse($site->has('nope.ru'));
        self::assertSame('damoony.ru', $site->folder('damoony.ru'));
        self::assertSame('damoony_ru', $site->namespace('damoony.ru'));
        self::assertNull($site->project('nope.ru'));
    }

    public function testProjectDefaultsForOptionalFields(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());
        $project = $site->requireProject('damoony.ru');

        self::assertSame('www', $project->scheme);
        self::assertSame('maintenance', $project->stub);
        self::assertSame('www', $project->defaultAlias);
        self::assertSame([], $project->langs);
        self::assertSame('', $project->storagePrefix('www'));
        self::assertSame('', $project->storageDb('www'));
        self::assertNull($project->alias('www')?->stub);
        self::assertSame('maintenance', $project->alias('www')?->stubOr('maintenance'));
    }

    public function testProjectOptionalFieldsAreParsed(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['scheme'] = 'landing';
        $data['domains_app']['damoony.ru']['stub'] = 'offline';
        $data['domains_app']['damoony.ru']['default_alias'] = 'docs';
        $data['domains_app']['damoony.ru']['langs'] = ['ru', 'en', 'de'];
        $data['domains_app']['damoony.ru']['aliases_storage'] = [
            'www' => ['db' => 'main', 'prefix' => 'd1_www__'],
        ];
        $data['domains_app']['damoony.ru']['aliases']['www']['stub'] = 'coffee';

        $project = SiteConfig::fromArray($data)->requireProject('damoony.ru');

        self::assertSame('landing', $project->scheme);
        self::assertSame('offline', $project->stub);
        self::assertSame('docs', $project->defaultAlias);
        self::assertSame(['ru', 'en', 'de'], $project->langs);
        self::assertSame('main', $project->storageDb('www'));
        self::assertSame('d1_www__', $project->storagePrefix('www'));
        self::assertSame('coffee', $project->alias('www')?->stub);
        self::assertSame('coffee', $project->alias('www')?->stubOr('maintenance'));
    }

    public function testResolveAcceptsProjectKey(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        self::assertSame('damoony.ru', $site->resolve('damoony.ru')->key);
        self::assertSame('damoony.ru', $site->resolveFolder('damoony.ru'));
    }

    public function testResolveAcceptsMirrorHost(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        self::assertSame('damoony.ru', $site->resolve('damoonyserver.ru')->key);
        self::assertSame('damoony.ru', $site->resolveFolder('damoonyserver.ru'));
        self::assertSame('damoony.ru', $site->resolveFolder('Damoonyserver.ru:443'));
    }

    public function testAliasesBelongToProject(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());
        $project = $site->requireProject('damoony.ru');

        self::assertSame(['www', 'docs'], $project->aliasNames());
        self::assertTrue($project->hasAlias('www'));
        self::assertFalse($project->hasAlias('login'));
        self::assertSame(['ru', 'en'], $project->aliasLangs('www'));
        self::assertSame(['ru'], $project->aliasLangs('docs'));
        self::assertTrue($project->isAliasAvailable('www'));
        self::assertFalse($project->isAliasAvailable('docs'));
        self::assertSame([], $project->aliasLangs('missing'));
    }

    public function testProjectByHostWithMirrors(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        self::assertSame('damoony.ru', $site->projectByHost('damoony.ru')?->key);
        self::assertSame('damoony.ru', $site->projectByHost('damoonyserver.ru')?->key);
        self::assertSame('damoony.ru', $site->folderByHost('damoonyserver.ru'));
        self::assertNull($site->projectByHost('unknown.ru'));
        self::assertNull($site->folderByHost('unknown.ru'));
    }

    public function testHostIsNormalized(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        self::assertSame('damoony.ru', SiteConfig::normalizeHost('Damoony.RU'));
        self::assertSame('damoony.ru', SiteConfig::normalizeHost('damoony.ru:8080'));
        self::assertSame('damoony.ru', SiteConfig::normalizeHost('damoony.ru.'));

        self::assertSame('damoony.ru', $site->projectByHost('Damoonyserver.RU:443')?->folder);
    }

    public function testHostMap(): void
    {
        $site = SiteConfig::fromArray(self::validConfig());

        self::assertSame(
            ['damoony.ru' => 'damoony.ru', 'damoonyserver.ru' => 'damoony.ru'],
            $site->hostMap(),
        );
    }

    public function testHostAvailability(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['mirrors']['damoonyserver.ru'] = ['available' => false];
        $site = SiteConfig::fromArray($data);

        self::assertTrue($site->isHostAvailable('damoony.ru'));
        self::assertFalse($site->isHostAvailable('damoonyserver.ru'));
        self::assertFalse($site->isHostAvailable('unknown.ru'));
    }

    public function testMirrorDefaultsToAvailable(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['mirrors']['noFlag.ru'] = [];
        $site = SiteConfig::fromArray($data);

        self::assertTrue($site->isHostAvailable('noFlag.ru'));
    }

    public function testIpv4MirrorIsAccepted(): void
    {
        $data = self::validConfig();
        $data['domains_app']['damoony.ru']['mirrors']['187.188.1.1'] = ['available' => true];
        $site = SiteConfig::fromArray($data);

        self::assertSame('damoony.ru', $site->projectByHost('187.188.1.1')?->key);
        self::assertTrue(SiteConfig::isValidHost('187.188.1.1'));
    }

    public function testAllowsEmptyDomainsApp(): void
    {
        $site = SiteConfig::fromArray(['domains_app' => []]);

        self::assertSame([], $site->projectKeys());
        self::assertSame([], $site->hostMap());
        self::assertNull($site->projectByHost('any.ru'));
    }

    public function testServiceKeysAreIgnored(): void
    {
        $data = self::validConfig();
        $data['_readme'] = 'документация';
        $data['domains_app']['_note'] = 'служебный ключ';
        $data['domains_app']['damoony.ru']['aliases']['_note'] = 'служебный ключ';

        $site = SiteConfig::fromArray($data);

        self::assertSame(['damoony.ru'], $site->projectKeys());
    }

    public function testRepoConfigIsValid(): void
    {
        $path = dirname(__DIR__, 5) . '/config/site.config';
        if (!is_file($path)) {
            self::markTestSkipped('config/site.config отсутствует (локальный конфиг не в git)');
        }

        $site = SiteConfig::fromFile($path);

        self::assertTrue($site->has('damoony.ru'));
        self::assertSame('damoony.ru', $site->folderByHost('damoonyserver.ru'));
        self::assertSame('damoony_ru', $site->namespace('damoony.ru'));
    }
}
