<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Data\Ior;
use Phpurr\Cats\Data\IorLeft;
use Phpurr\Cats\Data\IorRight;
use Phpurr\Cats\Data\IorBoth;
use Phpurr\Cats\Data\IorKind;

final class IorTest extends TestCase
{
    // --- Creation ---

    public function testLeftCreation(): void
    {
        $ior = Ior::left('error');
        $this->assertInstanceOf(IorLeft::class, $ior);
    }

    public function testRightCreation(): void
    {
        $ior = Ior::right(42);
        $this->assertInstanceOf(IorRight::class, $ior);
    }

    public function testBothCreation(): void
    {
        $ior = Ior::both('warning', 42);
        $this->assertInstanceOf(IorBoth::class, $ior);
    }

    // --- Kind ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Ior::left('error'));
        $this->assertInstanceOf(Kind::class, Ior::right(42));
        $this->assertInstanceOf(Kind::class, Ior::both('warning', 42));
    }

    public function testImplementsKind2(): void
    {
        $this->assertInstanceOf(Kind2::class, Ior::left('error'));
        $this->assertInstanceOf(Kind2::class, Ior::right(42));
        $this->assertInstanceOf(Kind2::class, Ior::both('warning', 42));
    }

    // --- Match ---

    public function testMatchLeft(): void
    {
        $result = Ior::left('error')->match(
            left: fn(string $e) => "Left: $e",
            right: fn(int $x) => "Right: $x",
            both: fn(string $e, int $x) => "Both: $e, $x",
        );
        $this->assertSame('Left: error', $result);
    }

    public function testMatchRight(): void
    {
        $result = Ior::right(42)->match(
            left: fn(string $e) => "Left: $e",
            right: fn(int $x) => "Right: $x",
            both: fn(string $e, int $x) => "Both: $e, $x",
        );
        $this->assertSame('Right: 42', $result);
    }

    public function testMatchBoth(): void
    {
        $result = Ior::both('warning', 42)->match(
            left: fn(string $e) => "Left: $e",
            right: fn(int $x) => "Right: $x",
            both: fn(string $e, int $x) => "Both: $e, $x",
        );
        $this->assertSame('Both: warning, 42', $result);
    }

    // --- Boolean checks ---

    public function testIsLeft(): void
    {
        $this->assertTrue(Ior::left('error')->isLeft());
        $this->assertFalse(Ior::right(42)->isLeft());
        $this->assertFalse(Ior::both('warning', 42)->isLeft());
    }

    public function testIsRight(): void
    {
        $this->assertFalse(Ior::left('error')->isRight());
        $this->assertTrue(Ior::right(42)->isRight());
        $this->assertFalse(Ior::both('warning', 42)->isRight());
    }

    public function testIsBoth(): void
    {
        $this->assertFalse(Ior::left('error')->isBoth());
        $this->assertFalse(Ior::right(42)->isBoth());
        $this->assertTrue(Ior::both('warning', 42)->isBoth());
    }

    // --- Fix ---

    public function testFix(): void
    {
        /** @var Kind<Kind<IorKind, string>, int> $kind */
        $kind = Ior::right(42);
        $ior = Ior::fix($kind);
        $this->assertInstanceOf(Ior::class, $ior);
    }

    public function testFixPreservesLeft(): void
    {
        $ior = Ior::fix(Ior::left('error'));
        $this->assertTrue($ior->isLeft());
    }

    public function testFixPreservesBoth(): void
    {
        $ior = Ior::fix(Ior::both('warning', 42));
        $this->assertTrue($ior->isBoth());
    }

    // --- Value access ---

    public function testLeftValue(): void
    {
        $left = new IorLeft('error');
        $this->assertSame('error', $left->value);
    }

    public function testRightValue(): void
    {
        $right = new IorRight(42);
        $this->assertSame(42, $right->value);
    }

    public function testBothValues(): void
    {
        $both = new IorBoth('warning', 42);
        $this->assertSame('warning', $both->left);
        $this->assertSame(42, $both->right);
    }
}
