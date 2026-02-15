<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntShow;
use Phpurr\Cats\Kernel\Instances\StringShow;
use Phpurr\Cats\Kernel\Instances\FloatShow;
use Phpurr\Cats\Kernel\Instances\BoolShow;

final class ShowTest extends TestCase
{
    public function testIntShow(): void
    {
        $show = new IntShow();
        $this->assertSame('42', $show->show(42));
    }

    public function testStringShow(): void
    {
        $show = new StringShow();
        $this->assertSame('"hello"', $show->show('hello'));
    }

    public function testFloatShow(): void
    {
        $show = new FloatShow();
        $this->assertSame('3.14', $show->show(3.14));
    }

    public function testBoolShow(): void
    {
        $show = new BoolShow();
        $this->assertSame('true', $show->show(true));
        $this->assertSame('false', $show->show(false));
    }
}
