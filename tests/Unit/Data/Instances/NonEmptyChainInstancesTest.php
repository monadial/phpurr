<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\NonEmptyChain;
use Phpurr\Cats\Data\Instances\NonEmptyChainInstances;

final class NonEmptyChainInstancesTest extends TestCase
{
    private NonEmptyChainInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new NonEmptyChainInstances();
    }

    // --- Functor ---

    public function testMap(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->map($nec, fn(int $x) => $x * 2));
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    public function testMapSingle(): void
    {
        $nec = NonEmptyChain::one(21);
        $result = NonEmptyChain::fix($this->inst->map($nec, fn(int $x) => $x * 2));
        $this->assertSame([42], $result->toArray());
    }

    public function testMapIdentity(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->map($nec, fn(mixed $x) => $x));
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testMapComposition(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $f = fn(int $x) => $x + 1;
        $g = fn(int $x) => $x * 2;

        $left = NonEmptyChain::fix($this->inst->map($this->inst->map($nec, $f), $g));
        $right = NonEmptyChain::fix($this->inst->map($nec, fn(int $x) => $g($f($x))));
        $this->assertSame($left->toArray(), $right->toArray());
    }

    // --- Invariant ---

    public function testImap(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->imap($nec, fn(int $x) => $x * 2, fn(int $x) => intdiv($x, 2)));
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = NonEmptyChain::fix($this->inst->pure(42));
        $this->assertSame([42], $result->toArray());
    }

    // --- Apply ---

    public function testAp(): void
    {
        $ff = NonEmptyChain::of(
            fn(int $x) => $x * 2,
            fn(int $x) => $x + 10,
        );
        $fa = NonEmptyChain::of(1, 2);
        $result = NonEmptyChain::fix($this->inst->ap($ff, $fa));
        // [f1(1), f1(2), f2(1), f2(2)] = [2, 4, 11, 12]
        $this->assertSame([2, 4, 11, 12], $result->toArray());
    }

    public function testMap2(): void
    {
        $result = NonEmptyChain::fix($this->inst->map2(
            NonEmptyChain::of(1, 2),
            NonEmptyChain::of(10, 20),
            fn(int $a, int $b) => $a + $b,
        ));
        // [1+10, 1+20, 2+10, 2+20] = [11, 21, 12, 22]
        $this->assertSame([11, 21, 12, 22], $result->toArray());
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->flatMap(
            $nec,
            fn(int $x) => NonEmptyChain::of($x, $x * 10),
        ));
        $this->assertSame([1, 10, 2, 20, 3, 30], $result->toArray());
    }

    public function testFlatMapSingle(): void
    {
        $nec = NonEmptyChain::one(5);
        $result = NonEmptyChain::fix($this->inst->flatMap(
            $nec,
            fn(int $x) => NonEmptyChain::one($x * 2),
        ));
        $this->assertSame([10], $result->toArray());
    }

    public function testFlatten(): void
    {
        $nec = NonEmptyChain::of(
            NonEmptyChain::of(1, 2),
            NonEmptyChain::of(3, 4),
        );
        $result = NonEmptyChain::fix($this->inst->flatten($nec));
        $this->assertSame([1, 2, 3, 4], $result->toArray());
    }

    // --- Monad Laws ---

    public function testLeftIdentity(): void
    {
        $f = fn(int $x) => NonEmptyChain::of($x, $x * 2);
        $result = NonEmptyChain::fix($this->inst->flatMap($this->inst->pure(5), $f));
        $expected = NonEmptyChain::fix($f(5));
        $this->assertSame($expected->toArray(), $result->toArray());
    }

    public function testRightIdentity(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->flatMap($nec, fn(mixed $a) => $this->inst->pure($a)));
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testAssociativity(): void
    {
        $nec = NonEmptyChain::of(1, 2);
        $f = fn(int $x) => NonEmptyChain::of($x, $x + 1);
        $g = fn(int $x) => NonEmptyChain::one($x * 10);

        $left = NonEmptyChain::fix($this->inst->flatMap($this->inst->flatMap($nec, $f), $g));
        $right = NonEmptyChain::fix($this->inst->flatMap($nec, fn(int $a) => $this->inst->flatMap($f($a), $g)));
        $this->assertSame($left->toArray(), $right->toArray());
    }

    // --- Comonad ---

    public function testExtract(): void
    {
        $nec = NonEmptyChain::of(42, 1, 2);
        $this->assertSame(42, $this->inst->extract($nec));
    }

    public function testExtractSingleton(): void
    {
        $nec = NonEmptyChain::one(42);
        $this->assertSame(42, $this->inst->extract($nec));
    }

    public function testCoflatMap(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->coflatMap(
            $nec,
            fn($nec) => NonEmptyChain::fix($nec)->head(),
        ));
        // Sliding suffixes: [1,2,3] -> head([1,2,3])=1, head([2,3])=2, head([3])=3
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testCoflatMapSum(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $sum = fn($nec) => array_sum(NonEmptyChain::fix($nec)->toArray());
        $result = NonEmptyChain::fix($this->inst->coflatMap($nec, $sum));
        // sum([1,2,3])=6, sum([2,3])=5, sum([3])=3
        $this->assertSame([6, 5, 3], $result->toArray());
    }

    public function testCoflatten(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = NonEmptyChain::fix($this->inst->coflatten($nec));
        // Should produce [[1,2,3], [2,3], [3]]
        $this->assertSame(3, $result->count());
        $first = NonEmptyChain::fix($result->head());
        $this->assertSame([1, 2, 3], $first->toArray());
    }

    // --- SemigroupK ---

    public function testCombineK(): void
    {
        $a = NonEmptyChain::of(1, 2);
        $b = NonEmptyChain::of(3, 4);
        $result = NonEmptyChain::fix($this->inst->combineK($a, $b));
        $this->assertSame([1, 2, 3, 4], $result->toArray());
    }

    public function testCombineKAssociativity(): void
    {
        $a = NonEmptyChain::of(1);
        $b = NonEmptyChain::of(2);
        $c = NonEmptyChain::of(3);

        $left = NonEmptyChain::fix($this->inst->combineK($this->inst->combineK($a, $b), $c));
        $right = NonEmptyChain::fix($this->inst->combineK($a, $this->inst->combineK($b, $c)));
        $this->assertSame($left->toArray(), $right->toArray());
    }

    // --- Foldable ---

    public function testFoldLeft(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = $this->inst->foldLeft($nec, 0, fn(int $acc, int $x) => $acc + $x);
        $this->assertSame(6, $result);
    }

    public function testFoldLeftString(): void
    {
        $nec = NonEmptyChain::of('a', 'b', 'c');
        $result = $this->inst->foldLeft($nec, '', fn(string $acc, string $x) => $acc . $x);
        $this->assertSame('abc', $result);
    }

    public function testFoldRight(): void
    {
        $nec = NonEmptyChain::of('a', 'b', 'c');
        $result = $this->inst->foldRight($nec, '', fn(string $a, string $acc) => $a . $acc);
        $this->assertSame('abc', $result);
    }

    public function testFoldRightReversed(): void
    {
        $nec = NonEmptyChain::of(1, 2, 3);
        $result = $this->inst->foldRight($nec, [], fn(int $a, array $acc) => [...$acc, $a]);
        $this->assertSame([3, 2, 1], $result);
    }
}
