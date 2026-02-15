<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Data\Validated;
use Phpurr\Cats\Data\Valid;
use Phpurr\Cats\Data\Invalid;
use Phpurr\Cats\Data\ValidatedKind;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Left;

final class ValidatedTest extends TestCase
{
    public function testValidCreation(): void
    {
        $validated = Validated::valid(42);
        $this->assertInstanceOf(Valid::class, $validated);
    }

    public function testInvalidCreation(): void
    {
        $validated = Validated::invalid('error');
        $this->assertInstanceOf(Invalid::class, $validated);
    }

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Validated::valid(42));
        $this->assertInstanceOf(Kind::class, Validated::invalid('error'));
    }

    public function testImplementsKind2(): void
    {
        $this->assertInstanceOf(Kind2::class, Validated::valid(42));
        $this->assertInstanceOf(Kind2::class, Validated::invalid('error'));
    }

    public function testMatchValid(): void
    {
        $result = Validated::valid(42)->match(
            fn(string $e) => "Error: $e",
            fn(int $x) => "Got: $x",
        );
        $this->assertSame('Got: 42', $result);
    }

    public function testMatchInvalid(): void
    {
        $result = Validated::invalid('oops')->match(
            fn(string $e) => "Error: $e",
            fn(int $x) => "Got: $x",
        );
        $this->assertSame('Error: oops', $result);
    }

    public function testIsValid(): void
    {
        $this->assertTrue(Validated::valid(42)->isValid());
        $this->assertFalse(Validated::invalid('error')->isValid());
    }

    public function testIsInvalid(): void
    {
        $this->assertFalse(Validated::valid(42)->isInvalid());
        $this->assertTrue(Validated::invalid('error')->isInvalid());
    }

    public function testGetOrElseValid(): void
    {
        $this->assertSame(42, Validated::valid(42)->getOrElse(0));
    }

    public function testGetOrElseInvalid(): void
    {
        $this->assertSame(0, Validated::invalid('error')->getOrElse(0));
    }

    public function testToEitherValid(): void
    {
        $either = Validated::valid(42)->toEither();
        $this->assertInstanceOf(Right::class, $either);
        $this->assertSame(42, $either->getOrElse(0));
    }

    public function testToEitherInvalid(): void
    {
        $either = Validated::invalid('error')->toEither();
        $this->assertInstanceOf(Left::class, $either);
        $this->assertTrue($either->isLeft());
        $this->assertSame('error', $either->match(fn($e) => $e, fn($a) => $a));
    }

    public function testFix(): void
    {
        /** @var Kind<Kind<ValidatedKind, string>, int> $kind */
        $kind = Validated::valid(42);
        $validated = Validated::fix($kind);
        $this->assertInstanceOf(Validated::class, $validated);
        $this->assertSame(42, $validated->getOrElse(0));
    }

    public function testValidValue(): void
    {
        $valid = new Valid(42);
        $this->assertSame(42, $valid->value);
    }

    public function testInvalidError(): void
    {
        $invalid = new Invalid('error');
        $this->assertSame('error', $invalid->error);
    }
}
