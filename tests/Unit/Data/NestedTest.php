<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Data\Nested;
use Phpurr\Cats\Data\NestedKind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Option;

final class NestedTest extends TestCase
{
    public function testCreation(): void
    {
        // Nested wraps Kind<F, Kind<G, A>>
        // e.g. Id<Option<int>> = Id(Some(42))
        $inner = Id::of(Option::some(42));
        $nested = Nested::of($inner);
        $this->assertInstanceOf(Nested::class, $nested);
    }

    public function testValue(): void
    {
        $inner = Id::of(Option::some(42));
        $nested = Nested::of($inner);
        $this->assertSame($inner, $nested->value());
    }

    public function testImplementsKind(): void
    {
        $nested = Nested::of(Id::of(Option::some(42)));
        $this->assertInstanceOf(Kind::class, $nested);
    }

    public function testImplementsBrandAware(): void
    {
        $nested = Nested::of(Id::of(Option::some(42)));
        $this->assertInstanceOf(BrandAware::class, $nested);
    }

    public function testBrand(): void
    {
        $this->assertSame(NestedKind::class, Nested::brand());
    }

    public function testFix(): void
    {
        /** @var Kind $kind */
        $kind = Nested::of(Id::of(Option::some(42)));
        $nested = Nested::fix($kind);
        $this->assertInstanceOf(Nested::class, $nested);
    }

    public function testFixPreservesValue(): void
    {
        $inner = Id::of(Option::some(42));
        /** @var Kind $kind */
        $kind = Nested::of($inner);
        $nested = Nested::fix($kind);
        $this->assertSame($inner, $nested->value());
    }

    public function testWithNone(): void
    {
        $inner = Id::of(Option::none());
        $nested = Nested::of($inner);
        $this->assertSame($inner, $nested->value());
    }

    public function testWithNestedId(): void
    {
        // Id<Id<int>>
        $inner = Id::of(Id::of(42));
        $nested = Nested::of($inner);
        $unwrapped = $nested->value();
        $outerValue = Id::fix($unwrapped)->value;
        $this->assertSame(42, Id::fix($outerValue)->value);
    }

    public function testValueRoundTrip(): void
    {
        $inner = Id::of(Option::some('hello'));
        $nested = Nested::of($inner);
        $this->assertSame($inner, $nested->value());
        // Can re-wrap
        $nested2 = Nested::of($nested->value());
        $this->assertSame($inner, $nested2->value());
    }
}
