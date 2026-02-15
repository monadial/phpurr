<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\StringEq;
use Phpurr\Cats\Kernel\Instances\FloatEq;
use Phpurr\Cats\Kernel\Instances\BoolEq;

final class EqTest extends TestCase
{
    public function testIntEqReflexive(): void
    {
        $eq = new IntEq();
        $this->assertTrue($eq->eqv(42, 42));
    }

    public function testIntEqSymmetric(): void
    {
        $eq = new IntEq();
        $this->assertSame($eq->eqv(1, 2), $eq->eqv(2, 1));
    }

    public function testIntNeqv(): void
    {
        $eq = new IntEq();
        $this->assertTrue($eq->neqv(1, 2));
        $this->assertFalse($eq->neqv(1, 1));
    }

    public function testStringEq(): void
    {
        $eq = new StringEq();
        $this->assertTrue($eq->eqv('hello', 'hello'));
        $this->assertFalse($eq->eqv('hello', 'world'));
    }

    public function testFloatEq(): void
    {
        $eq = new FloatEq();
        $this->assertTrue($eq->eqv(1.0, 1.0));
        $this->assertFalse($eq->eqv(1.0, 1.1));
    }

    public function testBoolEq(): void
    {
        $eq = new BoolEq();
        $this->assertTrue($eq->eqv(true, true));
        $this->assertFalse($eq->eqv(true, false));
    }
}
