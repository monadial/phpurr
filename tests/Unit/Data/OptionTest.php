<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\OptionKind;

final class OptionTest extends TestCase
{
    public function testSomeCreation(): void
    {
        $opt = Option::some(42);
        $this->assertInstanceOf(Some::class, $opt);
    }

    public function testNoneCreation(): void
    {
        $opt = Option::none();
        $this->assertInstanceOf(None::class, $opt);
    }

    public function testNoneIsSingleton(): void
    {
        $this->assertSame(Option::none(), Option::none());
    }

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Option::some(42));
        $this->assertInstanceOf(Kind::class, Option::none());
    }

    public function testMatchSome(): void
    {
        $result = Option::some(42)->match(
            some: fn(int $x) => "Got: $x",
            none: fn() => 'Nothing',
        );
        $this->assertSame('Got: 42', $result);
    }

    public function testMatchNone(): void
    {
        $result = Option::none()->match(
            some: fn(int $x) => "Got: $x",
            none: fn() => 'Nothing',
        );
        $this->assertSame('Nothing', $result);
    }

    public function testIsDefined(): void
    {
        $this->assertTrue(Option::some(42)->isDefined());
        $this->assertFalse(Option::none()->isDefined());
    }

    public function testIsEmpty(): void
    {
        $this->assertFalse(Option::some(42)->isEmpty());
        $this->assertTrue(Option::none()->isEmpty());
    }

    public function testGetOrElse(): void
    {
        $this->assertSame(42, Option::some(42)->getOrElse(0));
        $this->assertSame(0, Option::none()->getOrElse(0));
    }

    public function testOrElse(): void
    {
        $this->assertSame(42, Option::some(42)->orElse(fn() => Option::some(0))->getOrElse(-1));
        $this->assertSame(0, Option::none()->orElse(fn() => Option::some(0))->getOrElse(-1));
    }

    public function testGetOrNull(): void
    {
        $this->assertSame(42, Option::some(42)->getOrNull());
        $this->assertNull(Option::none()->getOrNull());
    }

    public function testFromNullable(): void
    {
        $this->assertInstanceOf(Some::class, Option::fromNullable(42));
        $this->assertInstanceOf(None::class, Option::fromNullable(null));
    }

    public function testFix(): void
    {
        /** @var Kind<OptionKind, int> $kind */
        $kind = Option::some(42);
        $option = Option::fix($kind);
        $this->assertInstanceOf(Option::class, $option);
        $this->assertSame(42, $option->getOrElse(0));
    }
}
