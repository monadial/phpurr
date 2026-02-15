<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\EitherKind;

final class EitherTest extends TestCase
{
    public function testRightCreation(): void
    {
        $either = Either::right(42);
        $this->assertInstanceOf(Right::class, $either);
    }

    public function testLeftCreation(): void
    {
        $either = Either::left('error');
        $this->assertInstanceOf(Left::class, $either);
    }

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Either::right(42));
        $this->assertInstanceOf(Kind::class, Either::left('error'));
    }

    public function testImplementsKind2(): void
    {
        $this->assertInstanceOf(Kind2::class, Either::right(42));
        $this->assertInstanceOf(Kind2::class, Either::left('error'));
    }

    public function testMatchRight(): void
    {
        $result = Either::right(42)->match(
            fn(string $e) => "Error: $e",
            fn(int $x) => "Got: $x",
        );
        $this->assertSame('Got: 42', $result);
    }

    public function testMatchLeft(): void
    {
        $result = Either::left('oops')->match(
            fn(string $e) => "Error: $e",
            fn(int $x) => "Got: $x",
        );
        $this->assertSame('Error: oops', $result);
    }

    public function testIsRight(): void
    {
        $this->assertTrue(Either::right(42)->isRight());
        $this->assertFalse(Either::left('error')->isRight());
    }

    public function testIsLeft(): void
    {
        $this->assertFalse(Either::right(42)->isLeft());
        $this->assertTrue(Either::left('error')->isLeft());
    }

    public function testGetOrElseRight(): void
    {
        $this->assertSame(42, Either::right(42)->getOrElse(0));
    }

    public function testGetOrElseLeft(): void
    {
        $this->assertSame(0, Either::left('error')->getOrElse(0));
    }

    public function testFix(): void
    {
        /** @var Kind<Kind<EitherKind, string>, int> $kind */
        $kind = Either::right(42);
        $either = Either::fix($kind);
        $this->assertInstanceOf(Either::class, $either);
        $this->assertSame(42, $either->getOrElse(0));
    }

    public function testSwapRight(): void
    {
        $swapped = Either::right(42)->swap();
        $this->assertInstanceOf(Left::class, $swapped);
        $this->assertSame(42, $swapped->match(fn($e) => $e, fn($a) => $a));
    }

    public function testSwapLeft(): void
    {
        $swapped = Either::left('error')->swap();
        $this->assertInstanceOf(Right::class, $swapped);
        $this->assertSame('error', $swapped->getOrElse('default'));
    }

    public function testRightValue(): void
    {
        $right = new Right(42);
        $this->assertSame(42, $right->value);
    }

    public function testLeftValue(): void
    {
        $left = new Left('error');
        $this->assertSame('error', $left->value);
    }
}
