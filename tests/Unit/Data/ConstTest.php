<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Data\Const_;
use Phpurr\Cats\Data\Const_Kind;

final class ConstTest extends TestCase
{
    public function testCreation(): void
    {
        $c = Const_::of(42);
        $this->assertInstanceOf(Const_::class, $c);
        $this->assertSame(42, $c->getConst());
    }

    public function testOfWithString(): void
    {
        $c = Const_::of('hello');
        $this->assertSame('hello', $c->getConst());
    }

    public function testOfWithArray(): void
    {
        $c = Const_::of([1, 2, 3]);
        $this->assertSame([1, 2, 3], $c->getConst());
    }

    public function testOfWithNull(): void
    {
        $c = Const_::of(null);
        $this->assertNull($c->getConst());
    }

    public function testImplementsKind(): void
    {
        $c = Const_::of(42);
        $this->assertInstanceOf(Kind::class, $c);
    }

    public function testImplementsKind2(): void
    {
        $c = Const_::of(42);
        $this->assertInstanceOf(Kind2::class, $c);
    }

    public function testImplementsBrandAware(): void
    {
        $c = Const_::of(42);
        $this->assertInstanceOf(BrandAware::class, $c);
    }

    public function testBrand(): void
    {
        $this->assertSame(Const_Kind::class, Const_::brand());
    }

    public function testFix(): void
    {
        /** @var Kind $kind */
        $kind = Const_::of(42);
        $c = Const_::fix($kind);
        $this->assertInstanceOf(Const_::class, $c);
        $this->assertSame(42, $c->getConst());
    }

    public function testRetag(): void
    {
        $c = Const_::of(42);
        $retagged = $c->retag();
        $this->assertSame(42, $retagged->getConst());
        // retag returns the same object (identity on value)
        $this->assertSame($c, $retagged);
    }

    public function testPhantomTypeIsIgnored(): void
    {
        // Const_<int, string> and Const_<int, bool> hold the same int
        // The phantom type A doesn't affect the runtime value
        $c = Const_::of(42);
        $this->assertSame(42, $c->getConst());
        $retagged = $c->retag(); // "change" phantom from A to B
        $this->assertSame(42, $retagged->getConst());
    }

    public function testOfWithObject(): void
    {
        $obj = new \stdClass();
        $obj->x = 99;
        $c = Const_::of($obj);
        $this->assertSame($obj, $c->getConst());
    }

    public function testOfWithBooleans(): void
    {
        $this->assertTrue(Const_::of(true)->getConst());
        $this->assertFalse(Const_::of(false)->getConst());
    }

    public function testOfWithFloat(): void
    {
        $c = Const_::of(3.14);
        $this->assertSame(3.14, $c->getConst());
    }
}
