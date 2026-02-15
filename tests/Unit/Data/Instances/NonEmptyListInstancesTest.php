<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\NonEmptyList;
use Phpurr\Cats\Data\Instances\NonEmptyListInstances;

final class NonEmptyListInstancesTest extends TestCase
{
    private NonEmptyListInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new NonEmptyListInstances();
    }

    // --- Functor ---

    public function testMap(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = NonEmptyList::fix($this->inst->map($nel, fn(int $x) => $x * 2));
        $this->assertSame([2, 4, 6], $result->toArray());
    }

    public function testMapSingle(): void
    {
        $nel = NonEmptyList::of(21);
        $result = NonEmptyList::fix($this->inst->map($nel, fn(int $x) => $x * 2));
        $this->assertSame([42], $result->toArray());
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = NonEmptyList::fix($this->inst->pure(42));
        $this->assertSame([42], $result->toArray());
    }

    // --- Apply ---

    public function testAp(): void
    {
        $ff = NonEmptyList::of(
            fn(int $x) => $x * 2,
            fn(int $x) => $x + 10,
        );
        $fa = NonEmptyList::of(1, 2);
        $result = NonEmptyList::fix($this->inst->ap($ff, $fa));
        // [f1(1), f1(2), f2(1), f2(2)] = [2, 4, 11, 12]
        $this->assertSame([2, 4, 11, 12], $result->toArray());
    }

    public function testMap2(): void
    {
        $result = NonEmptyList::fix($this->inst->map2(
            NonEmptyList::of(1, 2),
            NonEmptyList::of(10, 20),
            fn(int $a, int $b) => $a + $b,
        ));
        // [1+10, 1+20, 2+10, 2+20] = [11, 21, 12, 22]
        $this->assertSame([11, 21, 12, 22], $result->toArray());
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = NonEmptyList::fix($this->inst->flatMap(
            $nel,
            fn(int $x) => NonEmptyList::of($x, $x * 10),
        ));
        $this->assertSame([1, 10, 2, 20, 3, 30], $result->toArray());
    }

    public function testFlatMapSingle(): void
    {
        $nel = NonEmptyList::of(5);
        $result = NonEmptyList::fix($this->inst->flatMap(
            $nel,
            fn(int $x) => NonEmptyList::of($x * 2),
        ));
        $this->assertSame([10], $result->toArray());
    }

    public function testFlatten(): void
    {
        $nel = NonEmptyList::of(
            NonEmptyList::of(1, 2),
            NonEmptyList::of(3, 4),
        );
        $result = NonEmptyList::fix($this->inst->flatten($nel));
        $this->assertSame([1, 2, 3, 4], $result->toArray());
    }

    // --- Monad Laws ---

    public function testLeftIdentity(): void
    {
        $f = fn(int $x) => NonEmptyList::of($x, $x * 2);
        $result = NonEmptyList::fix($this->inst->flatMap($this->inst->pure(5), $f));
        $expected = NonEmptyList::fix($f(5));
        $this->assertSame($expected->toArray(), $result->toArray());
    }

    public function testRightIdentity(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = NonEmptyList::fix($this->inst->flatMap($nel, fn(mixed $a) => $this->inst->pure($a)));
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    // --- Comonad ---

    public function testExtract(): void
    {
        $nel = NonEmptyList::of(42, 1, 2);
        $this->assertSame(42, $this->inst->extract($nel));
    }

    public function testCoflatMap(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = NonEmptyList::fix($this->inst->coflatMap(
            $nel,
            fn($nel) => NonEmptyList::fix($nel)->head(),
        ));
        // Sliding suffixes: [1,2,3] -> head([1,2,3])=1, head([2,3])=2, head([3])=3
        $this->assertSame([1, 2, 3], $result->toArray());
    }

    public function testCoflatMapSum(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $sum = fn($nel) => array_sum(NonEmptyList::fix($nel)->toArray());
        $result = NonEmptyList::fix($this->inst->coflatMap($nel, $sum));
        // sum([1,2,3])=6, sum([2,3])=5, sum([3])=3
        $this->assertSame([6, 5, 3], $result->toArray());
    }

    public function testCoflatten(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = NonEmptyList::fix($this->inst->coflatten($nel));
        // Should produce [[1,2,3], [2,3], [3]]
        $this->assertSame(3, $result->count());
        $first = NonEmptyList::fix($result->head());
        $this->assertSame([1, 2, 3], $first->toArray());
    }

    // --- SemigroupK ---

    public function testCombineK(): void
    {
        $a = NonEmptyList::of(1, 2);
        $b = NonEmptyList::of(3, 4);
        $result = NonEmptyList::fix($this->inst->combineK($a, $b));
        $this->assertSame([1, 2, 3, 4], $result->toArray());
    }

    // --- Foldable ---

    public function testFoldLeft(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = $this->inst->foldLeft($nel, 0, fn(int $acc, int $x) => $acc + $x);
        $this->assertSame(6, $result);
    }

    public function testFoldLeftString(): void
    {
        $nel = NonEmptyList::of('a', 'b', 'c');
        $result = $this->inst->foldLeft($nel, '', fn(string $acc, string $x) => $acc . $x);
        $this->assertSame('abc', $result);
    }

    public function testFoldRight(): void
    {
        $nel = NonEmptyList::of('a', 'b', 'c');
        $result = $this->inst->foldRight($nel, '', fn(string $a, string $acc) => $a . $acc);
        $this->assertSame('abc', $result);
    }

    public function testFoldRightReversed(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $result = $this->inst->foldRight($nel, [], fn(int $a, array $acc) => [...$acc, $a]);
        $this->assertSame([3, 2, 1], $result);
    }
}
