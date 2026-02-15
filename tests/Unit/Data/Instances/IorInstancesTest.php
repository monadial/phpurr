<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Ior;
use Phpurr\Cats\Data\IorLeft;
use Phpurr\Cats\Data\IorRight;
use Phpurr\Cats\Data\IorBoth;
use Phpurr\Cats\Data\Instances\IorInstances;
use Phpurr\Cats\Kernel\Instances\StringMonoid;

final class IorInstancesTest extends TestCase
{
    private IorInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new IorInstances(new StringMonoid());
    }

    // --- Functor ---

    public function testMapRight(): void
    {
        $result = $this->inst->map(Ior::right(21), fn(int $x) => $x * 2);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testMapLeftUnchanged(): void
    {
        $called = false;
        $result = $this->inst->map(
            Ior::left('error'),
            function (int $x) use (&$called) {
                $called = true;
                return $x * 2;
            },
        );
        $this->assertInstanceOf(IorLeft::class, Ior::fix($result));
        $this->assertFalse($called);
    }

    public function testMapBoth(): void
    {
        $result = $this->inst->map(Ior::both('warn', 21), fn(int $x) => $x * 2);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
        $this->assertSame('warn', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertInstanceOf(IorRight::class, Ior::fix($result));
        $this->assertSame(42, Ior::fix($result)->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // --- Apply ---

    public function testApRightRight(): void
    {
        $ff = Ior::right(fn(int $x) => $x * 2);
        $fa = Ior::right(21);
        $result = $this->inst->ap($ff, $fa);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testApBothRight(): void
    {
        $ff = Ior::both('warn1', fn(int $x) => $x * 2);
        $fa = Ior::right(21);
        $result = $this->inst->ap($ff, $fa);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
        $this->assertSame('warn1', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testApBothBothCombinesLefts(): void
    {
        $ff = Ior::both('warn1', fn(int $x) => $x * 2);
        $fa = Ior::both('warn2', 21);
        $result = $this->inst->ap($ff, $fa);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
        $this->assertSame('warn1warn2', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testApLeftLeftCombinesErrors(): void
    {
        $ff = Ior::left('err1');
        $fa = Ior::left('err2');
        $result = $this->inst->ap($ff, $fa);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('err1err2', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => null));
    }

    public function testApLeftRight(): void
    {
        $ff = Ior::left('err');
        $fa = Ior::right(21);
        $result = $this->inst->ap($ff, $fa);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
    }

    public function testApBothLeft(): void
    {
        $ff = Ior::both('warn', fn(int $x) => $x * 2);
        $fa = Ior::left('err');
        $result = $this->inst->ap($ff, $fa);
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('warnerr', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => null));
    }

    public function testMap2(): void
    {
        $result = $this->inst->map2(
            Ior::right(10),
            Ior::right(32),
            fn(int $a, int $b) => $a + $b,
        );
        $this->assertSame(42, Ior::fix($result)->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testMap2BothAccumulates(): void
    {
        $result = $this->inst->map2(
            Ior::both('w1', 10),
            Ior::both('w2', 32),
            fn(int $a, int $b) => $a + $b,
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
        $this->assertSame('w1w2', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    // --- FlatMap ---

    public function testFlatMapRight(): void
    {
        $result = $this->inst->flatMap(
            Ior::right(21),
            fn(int $x) => Ior::right($x * 2),
        );
        $this->assertSame(42, Ior::fix($result)->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testFlatMapLeftShortCircuits(): void
    {
        $called = false;
        $result = $this->inst->flatMap(
            Ior::left('error'),
            function (int $x) use (&$called) {
                $called = true;
                return Ior::right($x);
            },
        );
        $this->assertTrue(Ior::fix($result)->isLeft());
        $this->assertFalse($called);
    }

    public function testFlatMapBothToRightProducesBoth(): void
    {
        $result = $this->inst->flatMap(
            Ior::both('warn', 21),
            fn(int $x) => Ior::right($x * 2),
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
        $this->assertSame('warn', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testFlatMapBothToBothCombinesLefts(): void
    {
        $result = $this->inst->flatMap(
            Ior::both('w1', 21),
            fn(int $x) => Ior::both('w2', $x * 2),
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
        $this->assertSame('w1w2', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
    }

    public function testFlatMapBothToLeftCombinesLefts(): void
    {
        $result = $this->inst->flatMap(
            Ior::both('w1', 21),
            fn(int $x) => Ior::left('err'),
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('w1err', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => null));
    }

    public function testFlatten(): void
    {
        $result = $this->inst->flatten(Ior::right(Ior::right(42)));
        $this->assertSame(42, Ior::fix($result)->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // --- Monad Laws ---

    public function testLeftIdentity(): void
    {
        $f = fn(int $x) => Ior::right($x * 2);
        $result = $this->inst->flatMap($this->inst->pure(21), $f);
        $this->assertSame(42, Ior::fix($result)->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testRightIdentity(): void
    {
        $fa = Ior::right(42);
        $result = $this->inst->flatMap($fa, fn(mixed $a) => $this->inst->pure($a));
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // --- Bifunctor ---

    public function testBimapRight(): void
    {
        $result = $this->inst->bimap(
            Ior::right(21),
            fn(string $e) => strtoupper($e),
            fn(int $a) => $a * 2,
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testBimapLeft(): void
    {
        $result = $this->inst->bimap(
            Ior::left('error'),
            fn(string $e) => strtoupper($e),
            fn(int $a) => $a * 2,
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorLeft::class, $ior);
        $this->assertSame('ERROR', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => null));
    }

    public function testBimapBoth(): void
    {
        $result = $this->inst->bimap(
            Ior::both('warn', 21),
            fn(string $e) => strtoupper($e),
            fn(int $a) => $a * 2,
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('WARN', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testLeftMapLeft(): void
    {
        $result = $this->inst->leftMap(
            Ior::left('error'),
            fn(string $e) => strtoupper($e),
        );
        $ior = Ior::fix($result);
        $this->assertSame('ERROR', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => null));
    }

    public function testLeftMapRightPassesThrough(): void
    {
        $result = $this->inst->leftMap(
            Ior::right(42),
            fn(string $e) => strtoupper($e),
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorRight::class, $ior);
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testLeftMapBoth(): void
    {
        $result = $this->inst->leftMap(
            Ior::both('warn', 42),
            fn(string $e) => strtoupper($e),
        );
        $ior = Ior::fix($result);
        $this->assertInstanceOf(IorBoth::class, $ior);
        $this->assertSame('WARN', $ior->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(42, $ior->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    // --- Foldable ---

    public function testFoldLeftRight(): void
    {
        $result = $this->inst->foldLeft(Ior::right(10), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(15, $result);
    }

    public function testFoldLeftLeft(): void
    {
        $result = $this->inst->foldLeft(Ior::left('error'), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(5, $result);
    }

    public function testFoldLeftBoth(): void
    {
        $result = $this->inst->foldLeft(Ior::both('warn', 10), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(15, $result);
    }

    public function testFoldRightRight(): void
    {
        $result = $this->inst->foldRight(Ior::right(10), 5, fn(int $a, int $lb) => $a + $lb);
        $this->assertSame(15, $result);
    }

    public function testFoldRightLeft(): void
    {
        $result = $this->inst->foldRight(Ior::left('error'), 5, fn(int $a, int $lb) => $a + $lb);
        $this->assertSame(5, $result);
    }

    // --- Traverse ---

    public function testTraverseRight(): void
    {
        $optionInst = new \Phpurr\Cats\Data\Instances\OptionInstances();
        $result = $this->inst->traverse(
            $optionInst,
            Ior::right(42),
            fn(int $x) => \Phpurr\Cats\Data\Option::some($x * 2),
        );
        $option = \Phpurr\Cats\Data\Option::fix($result);
        $this->assertTrue($option->isDefined());
        $innerIor = Ior::fix($option->getOrElse(null));
        $this->assertInstanceOf(IorRight::class, $innerIor);
        $this->assertSame(84, $innerIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }

    public function testTraverseLeftPassesThrough(): void
    {
        $optionInst = new \Phpurr\Cats\Data\Instances\OptionInstances();
        $result = $this->inst->traverse(
            $optionInst,
            Ior::left('error'),
            fn(int $x) => \Phpurr\Cats\Data\Option::some($x * 2),
        );
        $option = \Phpurr\Cats\Data\Option::fix($result);
        $this->assertTrue($option->isDefined());
        $innerIor = Ior::fix($option->getOrElse(null));
        $this->assertInstanceOf(IorLeft::class, $innerIor);
    }

    public function testTraverseBothPreservesLeft(): void
    {
        $optionInst = new \Phpurr\Cats\Data\Instances\OptionInstances();
        $result = $this->inst->traverse(
            $optionInst,
            Ior::both('warn', 42),
            fn(int $x) => \Phpurr\Cats\Data\Option::some($x * 2),
        );
        $option = \Phpurr\Cats\Data\Option::fix($result);
        $this->assertTrue($option->isDefined());
        $innerIor = Ior::fix($option->getOrElse(null));
        $this->assertInstanceOf(IorBoth::class, $innerIor);
        $this->assertSame('warn', $innerIor->match(fn($a) => $a, fn($b) => null, fn($a, $b) => $a));
        $this->assertSame(84, $innerIor->match(fn($a) => null, fn($b) => $b, fn($a, $b) => $b));
    }
}
