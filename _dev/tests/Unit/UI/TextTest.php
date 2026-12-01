<?php

declare(strict_types=1);

namespace Damoony\Tests\Unit\Ui;

use Damoony\UI\Text;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase
{
    public function testEscapedText(): void
    {
        self::assertSame('&lt;b&gt;', Text::escaped('<b>')->release());
    }

    public function testRawText(): void
    {
        self::assertSame('<b>', Text::raw('<b>')->release());
    }

    public function testTextCannotBeMutated(): void
    {
        $this->expectException(\LogicException::class);
        Text::escaped('x')->append('y');
    }
}
