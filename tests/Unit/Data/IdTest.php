<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\IdKind;

final class IdTest extends TestCase
{
    public function testCreation(): void
    {
        $id = Id::of(42);
        $this->assertInstanceOf(Id::class, $id);
        $this->assertSame(42, $id->value);
    }

    public function testConstructor(): void
    {
        $id = new Id('hello');
        $this->assertSame('hello', $id->value);
    }

    public function testExtract(): void
    {
        $id = Id::of(42);
        $this->assertSame(42, $id->extract());
    }

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Id::of(42));
    }

    public function testFix(): void
    {
        /** @var Kind<IdKind, int> $kind */
        $kind = Id::of(42);
        $id = Id::fix($kind);
        $this->assertInstanceOf(Id::class, $id);
        $this->assertSame(42, $id->value);
    }

    public function testOfWithNull(): void
    {
        $id = Id::of(null);
        $this->assertNull($id->extract());
    }

    public function testOfWithDifferentTypes(): void
    {
        $this->assertSame(42, Id::of(42)->extract());
        $this->assertSame('hello', Id::of('hello')->extract());
        $this->assertSame([1, 2, 3], Id::of([1, 2, 3])->extract());
        $this->assertTrue(Id::of(true)->extract());
    }
}
