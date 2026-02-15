<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Chain;
use Phpurr\Cats\Data\ChainKind;
use Phpurr\Cats\Data\NonEmptyChain;
use Phpurr\Cats\Data\NonEmptyList;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Tuple2;

final class ChainTest extends TestCase
{
    // --- Creation ---

    public function testEmpty(): void
    {
        $chain = Chain::empty();
        $this->assertTrue($chain->isEmpty());
        $this->assertFalse($chain->nonEmpty());
        $this->assertSame([], $chain->toArray());
    }

    public function testOne(): void
    {
        $chain = Chain::one(42);
        $this->assertFalse($chain->isEmpty());
        $this->assertTrue($chain->nonEmpty());
        $this->assertSame([42], $chain->toArray());
    }

    public function testFromArrayEmpty(): void
    {
        $chain = Chain::fromArray([]);
        $this->assertTrue($chain->isEmpty());
        $this->assertSame([], $chain->toArray());
    }

    public function testFromArraySingle(): void
    {
        $chain = Chain::fromArray([42]);
        $this->assertSame([42], $chain->toArray());
    }

    public function testFromArrayMultiple(): void
    {
        $chain = Chain::fromArray([1, 2, 3, 4, 5]);
        $this->assertSame([1, 2, 3, 4, 5], $chain->toArray());
    }

    public function testFromArrayPreservesOrder(): void
    {
        $chain = Chain::fromArray([5, 3, 1, 4, 2]);
        $this->assertSame([5, 3, 1, 4, 2], $chain->toArray());
    }

    public function testFromNonEmptyList(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $chain = Chain::fromNonEmptyList($nel);
        $this->assertSame([1, 2, 3], $chain->toArray());
    }

    // --- Kind ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Chain::one(42));
        $this->assertInstanceOf(Kind::class, Chain::empty());
    }

    public function testBrand(): void
    {
        $this->assertSame(ChainKind::class, Chain::brand());
    }

    // --- Queries ---

    public function testIsEmptyOnEmpty(): void
    {
        $this->assertTrue(Chain::empty()->isEmpty());
    }

    public function testIsEmptyOnNonEmpty(): void
    {
        $this->assertFalse(Chain::one(1)->isEmpty());
    }

    public function testNonEmptyOnEmpty(): void
    {
        $this->assertFalse(Chain::empty()->nonEmpty());
    }

    public function testNonEmptyOnNonEmpty(): void
    {
        $this->assertTrue(Chain::one(1)->nonEmpty());
    }

    public function testCountEmpty(): void
    {
        $this->assertSame(0, Chain::empty()->count());
    }

    public function testCountSingleton(): void
    {
        $this->assertSame(1, Chain::one(42)->count());
    }

    public function testCountMultiple(): void
    {
        $this->assertSame(5, Chain::fromArray([1, 2, 3, 4, 5])->count());
    }

    public function testCountAfterAppend(): void
    {
        $chain = Chain::one(1)->append(2)->append(3);
        $this->assertSame(3, $chain->count());
    }

    // --- Append ---

    public function testAppendToEmpty(): void
    {
        $chain = Chain::empty()->append(1);
        $this->assertSame([1], $chain->toArray());
    }

    public function testAppendToSingleton(): void
    {
        $chain = Chain::one(1)->append(2);
        $this->assertSame([1, 2], $chain->toArray());
    }

    public function testAppendMultiple(): void
    {
        $chain = Chain::one(1)->append(2)->append(3);
        $this->assertSame([1, 2, 3], $chain->toArray());
    }

    // --- Prepend ---

    public function testPrependToEmpty(): void
    {
        $chain = Chain::empty()->prepend(1);
        $this->assertSame([1], $chain->toArray());
    }

    public function testPrependToSingleton(): void
    {
        $chain = Chain::one(2)->prepend(1);
        $this->assertSame([1, 2], $chain->toArray());
    }

    public function testPrependMultiple(): void
    {
        $chain = Chain::one(3)->prepend(2)->prepend(1);
        $this->assertSame([1, 2, 3], $chain->toArray());
    }

    // --- Concat ---

    public function testConcatEmptyEmpty(): void
    {
        $result = Chain::empty()->concat(Chain::empty());
        $this->assertTrue($result->isEmpty());
    }

    public function testConcatEmptyNonEmpty(): void
    {
        $result = Chain::empty()->concat(Chain::one(1));
        $this->assertSame([1], $result->toArray());
    }

    public function testConcatNonEmptyEmpty(): void
    {
        $result = Chain::one(1)->concat(Chain::empty());
        $this->assertSame([1], $result->toArray());
    }

    public function testConcatTwoChains(): void
    {
        $a = Chain::fromArray([1, 2]);
        $b = Chain::fromArray([3, 4]);
        $this->assertSame([1, 2, 3, 4], $a->concat($b)->toArray());
    }

    public function testConcatMultipleChains(): void
    {
        $a = Chain::fromArray([1, 2]);
        $b = Chain::fromArray([3, 4]);
        $c = Chain::fromArray([5, 6]);
        $this->assertSame([1, 2, 3, 4, 5, 6], $a->concat($b)->concat($c)->toArray());
    }

    // --- headOption ---

    public function testHeadOptionEmpty(): void
    {
        $this->assertTrue(Chain::empty()->headOption()->isEmpty());
    }

    public function testHeadOptionSingleton(): void
    {
        $opt = Chain::one(42)->headOption();
        $this->assertTrue($opt->isDefined());
        $this->assertSame(42, $opt->getOrElse(0));
    }

    public function testHeadOptionMultiple(): void
    {
        $opt = Chain::fromArray([1, 2, 3])->headOption();
        $this->assertSame(1, $opt->getOrElse(0));
    }

    public function testHeadOptionAfterPrepend(): void
    {
        $chain = Chain::fromArray([2, 3])->prepend(1);
        $this->assertSame(1, $chain->headOption()->getOrElse(0));
    }

    // --- lastOption ---

    public function testLastOptionEmpty(): void
    {
        $this->assertTrue(Chain::empty()->lastOption()->isEmpty());
    }

    public function testLastOptionSingleton(): void
    {
        $this->assertSame(42, Chain::one(42)->lastOption()->getOrElse(0));
    }

    public function testLastOptionMultiple(): void
    {
        $this->assertSame(3, Chain::fromArray([1, 2, 3])->lastOption()->getOrElse(0));
    }

    public function testLastOptionAfterAppend(): void
    {
        $chain = Chain::fromArray([1, 2])->append(3);
        $this->assertSame(3, $chain->lastOption()->getOrElse(0));
    }

    // --- uncons ---

    public function testUnconsEmpty(): void
    {
        $this->assertNull(Chain::empty()->uncons());
    }

    public function testUnconsSingleton(): void
    {
        $result = Chain::one(42)->uncons();
        $this->assertNotNull($result);
        $this->assertInstanceOf(Tuple2::class, $result);
        $this->assertSame(42, $result->first);
        $this->assertTrue($result->second->isEmpty());
    }

    public function testUnconsMultiple(): void
    {
        $result = Chain::fromArray([1, 2, 3])->uncons();
        $this->assertNotNull($result);
        $this->assertSame(1, $result->first);
        $this->assertSame([2, 3], $result->second->toArray());
    }

    // --- map ---

    public function testMapEmpty(): void
    {
        $result = Chain::empty()->map(fn(int $x) => $x * 2);
        $this->assertTrue($result->isEmpty());
    }

    public function testMapSingleton(): void
    {
        $result = Chain::one(21)->map(fn(int $x) => $x * 2);
        $this->assertSame([42], $result->toArray());
    }

    public function testMapMultiple(): void
    {
        $result = Chain::fromArray([1, 2, 3])->map(fn(int $x) => $x * 2);
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    // --- flatMap ---

    public function testFlatMapEmpty(): void
    {
        $result = Chain::empty()->flatMap(fn(int $x) => Chain::fromArray([$x, $x * 10]));
        $this->assertTrue($result->isEmpty());
    }

    public function testFlatMapSingleton(): void
    {
        $result = Chain::one(5)->flatMap(fn(int $x) => Chain::fromArray([$x, $x * 10]));
        $this->assertSame([5, 50], $result->toArray());
    }

    public function testFlatMapMultiple(): void
    {
        $result = Chain::fromArray([1, 2, 3])->flatMap(fn(int $x) => Chain::fromArray([$x, $x * 10]));
        $this->assertSame([1, 10, 2, 20, 3, 30], $result->toArray());
    }

    public function testFlatMapToEmpty(): void
    {
        $result = Chain::fromArray([1, 2, 3])->flatMap(fn(int $x) => Chain::empty());
        $this->assertTrue($result->isEmpty());
    }

    // --- filter ---

    public function testFilterEmpty(): void
    {
        $result = Chain::empty()->filter(fn(int $x) => $x > 2);
        $this->assertTrue($result->isEmpty());
    }

    public function testFilterAllMatch(): void
    {
        $result = Chain::fromArray([1, 2, 3])->filter(fn(int $x) => $x > 0);
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testFilterSomeMatch(): void
    {
        $result = Chain::fromArray([1, 2, 3, 4, 5])->filter(fn(int $x) => $x % 2 === 0);
        $this->assertSame([2, 4], $result->toArray());
    }

    public function testFilterNoneMatch(): void
    {
        $result = Chain::fromArray([1, 2, 3])->filter(fn(int $x) => $x > 10);
        $this->assertTrue($result->isEmpty());
    }

    // --- Conversions ---

    public function testToNonEmptyChainFromEmpty(): void
    {
        $this->assertNull(Chain::empty()->toNonEmptyChain());
    }

    public function testToNonEmptyChainFromNonEmpty(): void
    {
        $nec = Chain::fromArray([1, 2, 3])->toNonEmptyChain();
        $this->assertNotNull($nec);
        $this->assertInstanceOf(NonEmptyChain::class, $nec);
        $this->assertSame([1, 2, 3], $nec->toArray());
    }

    public function testToNonEmptyListFromEmpty(): void
    {
        $this->assertNull(Chain::empty()->toNonEmptyList());
    }

    public function testToNonEmptyListFromNonEmpty(): void
    {
        $nel = Chain::fromArray([1, 2, 3])->toNonEmptyList();
        $this->assertNotNull($nel);
        $this->assertSame([1, 2, 3], $nel->toArray());
    }

    // --- equals ---

    public function testEqualsEmpty(): void
    {
        $this->assertTrue(Chain::empty()->equals(Chain::empty()));
    }

    public function testEqualsSame(): void
    {
        $this->assertTrue(Chain::fromArray([1, 2, 3])->equals(Chain::fromArray([1, 2, 3])));
    }

    public function testEqualsDifferent(): void
    {
        $this->assertFalse(Chain::fromArray([1, 2])->equals(Chain::fromArray([1, 2, 3])));
    }

    public function testEqualsIgnoresStructure(): void
    {
        // Same elements but different internal tree structure
        $a = Chain::one(1)->append(2)->append(3);
        $b = Chain::fromArray([1, 2, 3]);
        $this->assertTrue($a->equals($b));
    }

    // --- Immutability ---

    public function testAppendDoesNotMutate(): void
    {
        $original = Chain::fromArray([1, 2]);
        $appended = $original->append(3);
        $this->assertSame([1, 2], $original->toArray());
        $this->assertSame([1, 2, 3], $appended->toArray());
    }

    public function testPrependDoesNotMutate(): void
    {
        $original = Chain::fromArray([2, 3]);
        $prepended = $original->prepend(1);
        $this->assertSame([2, 3], $original->toArray());
        $this->assertSame([1, 2, 3], $prepended->toArray());
    }

    public function testConcatDoesNotMutate(): void
    {
        $a = Chain::fromArray([1, 2]);
        $b = Chain::fromArray([3, 4]);
        $c = $a->concat($b);
        $this->assertSame([1, 2], $a->toArray());
        $this->assertSame([3, 4], $b->toArray());
        $this->assertSame([1, 2, 3, 4], $c->toArray());
    }

    // --- Fix ---

    public function testFix(): void
    {
        /** @var Kind<ChainKind, int> $kind */
        $kind = Chain::one(42);
        $chain = Chain::fix($kind);
        $this->assertInstanceOf(Chain::class, $chain);
        $this->assertSame([42], $chain->toArray());
    }

    // --- Large chains ---

    public function testLargeChainByAppend(): void
    {
        $chain = Chain::empty();
        for ($i = 0; $i < 100; $i++) {
            $chain = $chain->append($i);
        }
        $this->assertSame(100, $chain->count());
        $arr = $chain->toArray();
        $this->assertSame(0, $arr[0]);
        $this->assertSame(99, $arr[99]);
    }

    public function testLargeChainByPrepend(): void
    {
        $chain = Chain::empty();
        for ($i = 99; $i >= 0; $i--) {
            $chain = $chain->prepend($i);
        }
        $this->assertSame(100, $chain->count());
        $arr = $chain->toArray();
        $this->assertSame(0, $arr[0]);
        $this->assertSame(99, $arr[99]);
    }
}
