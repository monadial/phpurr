<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntOrder;
use Phpurr\Cats\Kernel\Instances\StringOrder;

final class OrderTest extends TestCase
{
    public function testIntOrderCompare(): void
    {
        $ord = new IntOrder();
        $this->assertSame(-1, $ord->compare(1, 2));
        $this->assertSame(0, $ord->compare(2, 2));
        $this->assertSame(1, $ord->compare(3, 2));
    }

    public function testIntOrderMax(): void
    {
        $ord = new IntOrder();
        $this->assertSame(5, $ord->max(3, 5));
        $this->assertSame(5, $ord->max(5, 3));
    }

    public function testIntOrderMin(): void
    {
        $ord = new IntOrder();
        $this->assertSame(3, $ord->min(3, 5));
        $this->assertSame(3, $ord->min(5, 3));
    }

    public function testIntOrderDerivedEqv(): void
    {
        $ord = new IntOrder();
        $this->assertTrue($ord->eqv(42, 42));
        $this->assertFalse($ord->eqv(1, 2));
    }

    public function testIntOrderDerivedNeqv(): void
    {
        $ord = new IntOrder();
        $this->assertTrue($ord->neqv(1, 2));
        $this->assertFalse($ord->neqv(1, 1));
    }

    public function testStringOrderCompare(): void
    {
        $ord = new StringOrder();
        $this->assertSame(-1, $ord->compare('apple', 'banana'));
        $this->assertSame(0, $ord->compare('hello', 'hello'));
        $this->assertSame(1, $ord->compare('banana', 'apple'));
    }

    public function testStringOrderMax(): void
    {
        $ord = new StringOrder();
        $this->assertSame('banana', $ord->max('apple', 'banana'));
    }

    public function testStringOrderMin(): void
    {
        $ord = new StringOrder();
        $this->assertSame('apple', $ord->min('apple', 'banana'));
    }

    public function testStringOrderDerivedEqv(): void
    {
        $ord = new StringOrder();
        $this->assertTrue($ord->eqv('hello', 'hello'));
        $this->assertFalse($ord->eqv('hello', 'world'));
    }
}
