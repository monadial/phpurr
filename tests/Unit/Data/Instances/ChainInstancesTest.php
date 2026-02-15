<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Chain;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\ChainInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;

final class ChainInstancesTest extends TestCase
{
    private ChainInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new ChainInstances();
    }

    // --- Functor ---

    public function testMapEmpty(): void
    {
        $result = Chain::fix($this->inst->map(Chain::empty(), fn(int $x) => $x * 2));
        $this->assertSame([], $result->toArray());
    }

    public function testMapSingleton(): void
    {
        $result = Chain::fix($this->inst->map(Chain::one(21), fn(int $x) => $x * 2));
        $this->assertSame([42], $result->toArray());
    }

    public function testMapMultiple(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = Chain::fix($this->inst->map($chain, fn(int $x) => $x * 2));
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    public function testMapIdentity(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = Chain::fix($this->inst->map($chain, fn(mixed $x) => $x));
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testMapComposition(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $f = fn(int $x) => $x + 1;
        $g = fn(int $x) => $x * 2;

        $left = Chain::fix($this->inst->map($this->inst->map($chain, $f), $g));
        $right = Chain::fix($this->inst->map($chain, fn(int $x) => $g($f($x))));
        $this->assertSame($left->toArray(), $right->toArray());
    }

    // --- Invariant ---

    public function testImap(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = Chain::fix($this->inst->imap($chain, fn(int $x) => $x * 2, fn(int $x) => intdiv($x, 2)));
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = Chain::fix($this->inst->pure(42));
        $this->assertSame([42], $result->toArray());
    }

    // --- Apply ---

    public function testAp(): void
    {
        $ff = Chain::fromArray([
            fn(int $x) => $x * 2,
            fn(int $x) => $x + 10,
        ]);
        $fa = Chain::fromArray([1, 2]);
        $result = Chain::fix($this->inst->ap($ff, $fa));
        // [f1(1), f1(2), f2(1), f2(2)] = [2, 4, 11, 12]
        $this->assertSame([2, 4, 11, 12], $result->toArray());
    }

    public function testApEmptyFunctions(): void
    {
        $ff = Chain::empty();
        $fa = Chain::fromArray([1, 2]);
        $result = Chain::fix($this->inst->ap($ff, $fa));
        $this->assertSame([], $result->toArray());
    }

    public function testApEmptyValues(): void
    {
        $ff = Chain::fromArray([fn(int $x) => $x * 2]);
        $fa = Chain::empty();
        $result = Chain::fix($this->inst->ap($ff, $fa));
        $this->assertSame([], $result->toArray());
    }

    public function testMap2(): void
    {
        $result = Chain::fix($this->inst->map2(
            Chain::fromArray([1, 2]),
            Chain::fromArray([10, 20]),
            fn(int $a, int $b) => $a + $b,
        ));
        // [1+10, 1+20, 2+10, 2+20] = [11, 21, 12, 22]
        $this->assertSame([11, 21, 12, 22], $result->toArray());
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = Chain::fix($this->inst->flatMap(
            $chain,
            fn(int $x) => Chain::fromArray([$x, $x * 10]),
        ));
        $this->assertSame([1, 10, 2, 20, 3, 30], $result->toArray());
    }

    public function testFlatMapEmpty(): void
    {
        $result = Chain::fix($this->inst->flatMap(
            Chain::empty(),
            fn(int $x) => Chain::one($x * 2),
        ));
        $this->assertSame([], $result->toArray());
    }

    public function testFlatMapToEmpty(): void
    {
        $result = Chain::fix($this->inst->flatMap(
            Chain::fromArray([1, 2, 3]),
            fn(int $x) => Chain::empty(),
        ));
        $this->assertSame([], $result->toArray());
    }

    public function testFlatten(): void
    {
        $chain = Chain::fromArray([
            Chain::fromArray([1, 2]),
            Chain::fromArray([3, 4]),
        ]);
        $result = Chain::fix($this->inst->flatten($chain));
        $this->assertSame([1, 2, 3, 4], $result->toArray());
    }

    public function testFlattenWithEmpty(): void
    {
        $chain = Chain::fromArray([
            Chain::fromArray([1, 2]),
            Chain::empty(),
            Chain::fromArray([3]),
        ]);
        $result = Chain::fix($this->inst->flatten($chain));
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    // --- Monad Laws ---

    public function testLeftIdentity(): void
    {
        $f = fn(int $x) => Chain::fromArray([$x, $x * 2]);
        $result = Chain::fix($this->inst->flatMap($this->inst->pure(5), $f));
        $expected = Chain::fix($f(5));
        $this->assertSame($expected->toArray(), $result->toArray());
    }

    public function testRightIdentity(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = Chain::fix($this->inst->flatMap($chain, fn(mixed $a) => $this->inst->pure($a)));
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testAssociativity(): void
    {
        $chain = Chain::fromArray([1, 2]);
        $f = fn(int $x) => Chain::fromArray([$x, $x + 1]);
        $g = fn(int $x) => Chain::fromArray([$x * 10]);

        $left = Chain::fix($this->inst->flatMap($this->inst->flatMap($chain, $f), $g));
        $right = Chain::fix($this->inst->flatMap($chain, fn(int $a) => $this->inst->flatMap($f($a), $g)));
        $this->assertSame($left->toArray(), $right->toArray());
    }

    // --- Alternative (SemigroupK + MonoidK) ---

    public function testCombineK(): void
    {
        $a = Chain::fromArray([1, 2]);
        $b = Chain::fromArray([3, 4]);
        $result = Chain::fix($this->inst->combineK($a, $b));
        $this->assertSame([1, 2, 3, 4], $result->toArray());
    }

    public function testCombineKEmpty(): void
    {
        $a = Chain::empty();
        $b = Chain::fromArray([1, 2]);
        $result = Chain::fix($this->inst->combineK($a, $b));
        $this->assertSame([1, 2], $result->toArray());
    }

    public function testEmptyK(): void
    {
        $result = Chain::fix($this->inst->emptyK());
        $this->assertTrue($result->isEmpty());
    }

    public function testAlternativeIdentity(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $empty = $this->inst->emptyK();
        $left = Chain::fix($this->inst->combineK($chain, $empty));
        $right = Chain::fix($this->inst->combineK($empty, $chain));
        $this->assertSame([1, 2, 3], $left->toArray());
        $this->assertSame([1, 2, 3], $right->toArray());
    }

    // --- Foldable ---

    public function testFoldLeftSum(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = $this->inst->foldLeft($chain, 0, fn(int $acc, int $x) => $acc + $x);
        $this->assertSame(6, $result);
    }

    public function testFoldLeftString(): void
    {
        $chain = Chain::fromArray(['a', 'b', 'c']);
        $result = $this->inst->foldLeft($chain, '', fn(string $acc, string $x) => $acc . $x);
        $this->assertSame('abc', $result);
    }

    public function testFoldLeftEmpty(): void
    {
        $result = $this->inst->foldLeft(Chain::empty(), 0, fn(int $acc, int $x) => $acc + $x);
        $this->assertSame(0, $result);
    }

    public function testFoldRight(): void
    {
        $chain = Chain::fromArray(['a', 'b', 'c']);
        $result = $this->inst->foldRight($chain, '', fn(string $a, string $acc) => $a . $acc);
        $this->assertSame('abc', $result);
    }

    public function testFoldRightReversed(): void
    {
        $chain = Chain::fromArray([1, 2, 3]);
        $result = $this->inst->foldRight($chain, [], fn(int $a, array $acc) => [...$acc, $a]);
        $this->assertSame([3, 2, 1], $result);
    }

    public function testFoldRightEmpty(): void
    {
        $result = $this->inst->foldRight(Chain::empty(), 0, fn(int $a, int $acc) => $a + $acc);
        $this->assertSame(0, $result);
    }

    // --- Traverse ---

    public function testTraverseEmpty(): void
    {
        $optInst = new OptionInstances();
        $result = $this->inst->traverse(
            $optInst,
            Chain::empty(),
            fn(int $x) => Option::some($x * 2),
        );
        // traverse over empty should be pure(empty) = Some(empty chain)
        $optResult = Option::fix($result);
        $this->assertTrue($optResult->isDefined());
        $chain = Chain::fix($optResult->getOrElse(Chain::empty()));
        $this->assertTrue($chain->isEmpty());
    }

    public function testTraverseAllSome(): void
    {
        $optInst = new OptionInstances();
        $chain = Chain::fromArray([1, 2, 3]);
        $result = $this->inst->traverse(
            $optInst,
            $chain,
            fn(int $x) => Option::some($x * 2),
        );
        $optResult = Option::fix($result);
        $this->assertTrue($optResult->isDefined());
        $resultChain = Chain::fix($optResult->getOrElse(Chain::empty()));
        $this->assertSame([2, 4, 6], $resultChain->toArray());
    }

    public function testTraverseWithNone(): void
    {
        $optInst = new OptionInstances();
        $chain = Chain::fromArray([1, 2, 3]);
        $result = $this->inst->traverse(
            $optInst,
            $chain,
            fn(int $x) => $x === 2 ? Option::none() : Option::some($x * 2),
        );
        $optResult = Option::fix($result);
        $this->assertTrue($optResult->isEmpty());
    }

    public function testSequence(): void
    {
        $optInst = new OptionInstances();
        $chain = Chain::fromArray([
            Option::some(1),
            Option::some(2),
            Option::some(3),
        ]);
        $result = $this->inst->sequence($optInst, $chain);
        $optResult = Option::fix($result);
        $this->assertTrue($optResult->isDefined());
        $resultChain = Chain::fix($optResult->getOrElse(Chain::empty()));
        $this->assertSame([1, 2, 3], $resultChain->toArray());
    }

    public function testSequenceWithNone(): void
    {
        $optInst = new OptionInstances();
        $chain = Chain::fromArray([
            Option::some(1),
            Option::none(),
            Option::some(3),
        ]);
        $result = $this->inst->sequence($optInst, $chain);
        $optResult = Option::fix($result);
        $this->assertTrue($optResult->isEmpty());
    }
}
