<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Chain;
use Phpurr\Cats\Data\NonEmptyChain;
use Phpurr\Cats\Data\NonEmptyChainKind;
use Phpurr\Cats\Data\NonEmptyList;

final class NonEmptyChainTest extends TestCase
{
    // --- Creation ---

    public function testOne(): void
    {
        $nec = NonEmptyChain::one(42);
        $this->assertSame([42], $nec->toArray());
    }

    public function testOfSingle(): void
    {
        $nec = NonEmptyChain::of(42);
        $this->assertSame([42], $nec->toArray());
    }

    public function testOfMultiple(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testFromChainNonEmpty(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $nec = NonEmptyChain::fromChain($chain);
        $this->assertNotNull($nec);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testFromChainEmpty(): void
    {
        $nec = NonEmptyChain::fromChain(Chain::empty());
        $this->assertNull($nec);
    }

    public function testFromArrayNonEmpty(): void
    {
        $nec = NonEmptyChain::fromArray([1, 2, 3]);
        $this->assertNotNull($nec);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testFromArrayEmpty(): void
    {
        $nec = NonEmptyChain::fromArray([]);
        $this->assertNull($nec);
    }

    public function testFromNonEmptyList(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $nec = NonEmptyChain::fromNonEmptyList($nel);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    // --- Kind ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, NonEmptyChain::one(42));
    }

    public function testBrand(): void
    {
        $this->assertSame(NonEmptyChainKind::class, NonEmptyChain::brand());
    }

    // --- Accessors ---

    public function testHead(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $this->assertSame(1, $nec->head());
    }

    public function testHeadSingleton(): void
    {
        $nec = NonEmptyChain::one(42);
        $this->assertSame(42, $nec->head());
    }

    public function testLast(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $this->assertSame(3, $nec->last());
    }

    public function testLastSingleton(): void
    {
        $nec = NonEmptyChain::one(42);
        $this->assertSame(42, $nec->last());
    }

    public function testTail(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $tail = $nec->tail();
        $this->assertInstanceOf(Chain::class, $tail);
        $this->assertSame([2, 3], $tail->toArray());
    }

    public function testTailSingleton(): void
    {
        $nec = NonEmptyChain::one(42);
        $tail = $nec->tail();
        $this->assertTrue($tail->isEmpty());
    }

    public function testToChain(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $chain = $nec->toChain();
        $this->assertInstanceOf(Chain::class, $chain);
        $this->assertSame([1, 2, 3], $chain->toArray());
    }

    public function testToArray(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testToNonEmptyList(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $nel = $nec->toNonEmptyList();
        $this->assertInstanceOf(NonEmptyList::class, $nel);
        $this->assertSame([1, 2, 3], $nel->toArray());
    }

    public function testCount(): void
    {
        $this->assertSame(1, NonEmptyChain::one(42)->count());
        $this->assertSame(3, NonEmptyChain::of(1, 2, 3)->count());
    }

    // --- Operations ---

    public function testAppend(): void
    {
        $nec = NonEmptyChain::of(1, 2)->append(3);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testPrepend(): void
    {
        $nec = NonEmptyChain::of(2, 3)->prepend(1);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testConcat(): void
    {
        $a = NonEmptyChain::of(1, 2);
        $b = NonEmptyChain::of(3, 4);
        $this->assertSame([1, 2, 3, 4], $a->concat($b)->toArray());
    }

    public function testConcatChain(): void
    {
        $nec = NonEmptyChain::of(1, 2);
        $chain = Chain::fromArray([3, 4]);
        $this->assertSame([1, 2, 3, 4], $nec->concatChain($chain)->toArray());
    }

    public function testConcatChainEmpty(): void
    {
        $nec = NonEmptyChain::of(1, 2);
        $chain = Chain::empty();
        $this->assertSame([1, 2], $nec->concatChain($chain)->toArray());
    }

    // --- Map ---

    public function testMap(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = $nec->map(fn(int $x) => $x * 2);
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = $nec->flatMap(fn(int $x) => NonEmptyChain::of($x, $x * 10));
        $this->assertSame([1, 10, 2, 20, 3, 30], $result->toArray());
    }

    // --- Equality ---

    public function testEqualsSame(): void
    {
        $a = NonEmptyChain::of(1, 2, 3);
        $b = NonEmptyChain::of(1, 2, 3);
        $this->assertTrue($a->equals($b));
    }

    public function testEqualsDifferent(): void
    {
        $a = NonEmptyChain::of(1, 2, 3);
        $b = NonEmptyChain::of(1, 2, 4);
        $this->assertFalse($a->equals($b));
    }

    // --- Immutability ---

    public function testAppendDoesNotMutate(): void
    {
        $original = NonEmptyChain::of(1, 2);
        $appended = $original->append(3);
        $this->assertSame([1, 2], $original->toArray());
        $this->assertSame([1, 2, 3], $appended->toArray());
    }

    public function testPrependDoesNotMutate(): void
    {
        $original = NonEmptyChain::of(2, 3);
        $prepended = $original->prepend(1);
        $this->assertSame([2, 3], $original->toArray());
        $this->assertSame([1, 2, 3], $prepended->toArray());
    }

    // --- Fix ---

    public function testFix(): void
    {
        /** @var Kind<NonEmptyChainKind, int> $kind */
        $kind = NonEmptyChain::one(42);
        $nec = NonEmptyChain::fix($kind);
        $this->assertInstanceOf(NonEmptyChain::class, $nec);
        $this->assertSame(42, $nec->head());
    }

    // --- Roundtrip conversions ---

    public function testChainToNecAndBack(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $nec = NonEmptyChain::fromChain($chain);
        $this->assertNotNull($nec);
        $back = $nec->toChain();
        $this->assertSame($chain->toArray(), $back->toArray());
    }

    public function testNelToNecAndBack(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $nec = NonEmptyChain::fromNonEmptyList($nel);
        $back = $nec->toNonEmptyList();
        $this->assertSame($nel->toArray(), $back->toArray());
    }
}
