<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Core\Settings;

use PHPUnit\Framework\TestCase;

abstract class SiteConfigTestCase extends TestCase
{
    /** @return array<string, mixed> */
    protected static function validConfig(): array
    {
        return [
            'domains_app' => [
                'damoony.ru' => [
                    'folder' => 'damoony.ru',
                    'namespace' => 'damoony_ru',
                    'mirrors' => [
                        'damoony.ru' => ['available' => true],
                        'damoonyserver.ru' => ['available' => true],
                    ],
                    'aliases' => [
                        'www' => ['available' => true, 'langs' => ['ru', 'en']],
                        'docs' => ['available' => false, 'langs' => ['ru']],
                    ],
                ],
            ],
        ];
    }
}
