<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\Instances\EitherInstances;
use Phpurr\Cats\Data\Instances\EitherEq;
use Phpurr\Cats\Data\Instances\EitherShow;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\StringEq;
use Phpurr\Cats\Kernel\Instances\IntShow;
use Phpurr\Cats\Kernel\Instances\StringShow;

final class EitherInstancesTest extends TestCase
{
    private EitherInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new EitherInstances();
    }

    // --- Functor ---

    public function testMapRight(): void
    {
        $result = $this->inst->map(Either::right(21), fn(int $x) => $x * 2);
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    public function testMapLeftShortCircuits(): void
    {
        $called = false;
        $result = $this->inst->map(
            Either::left('error'),
            function (int $x) use (&$called) {
                $called = true;
                return $x * 2;
            },
        );
        $this->assertTrue(Either::fix($result)->isLeft());
        $this->assertFalse($called);
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertInstanceOf(Right::class, Either::fix($result));
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    // --- Apply ---

    public function testApRightRight(): void
    {
        $ff = Either::right(fn(int $x) => $x * 2);
        $fa = Either::right(21);
        $result = $this->inst->ap($ff, $fa);
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    public function testApLeftValue(): void
    {
        $ff = Either::left('error');
        $fa = Either::right(21);
        $result = $this->inst->ap($ff, $fa);
        $this->assertTrue(Either::fix($result)->isLeft());
    }

    public function testApRightLeft(): void
    {
        $ff = Either::right(fn(int $x) => $x * 2);
        $fa = Either::left('error');
        $result = $this->inst->ap($ff, $fa);
        $this->assertTrue(Either::fix($result)->isLeft());
    }

    public function testMap2(): void
    {
        $result = $this->inst->map2(
            Either::right(10),
            Either::right(32),
            fn(int $a, int $b) => $a + $b,
        );
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    // --- FlatMap ---

    public function testFlatMapRight(): void
    {
        $result = $this->inst->flatMap(
            Either::right(21),
            fn(int $x) => Either::right($x * 2),
        );
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    public function testFlatMapLeftShortCircuits(): void
    {
        $called = false;
        $result = $this->inst->flatMap(
            Either::left('error'),
            function (int $x) use (&$called) {
                $called = true;
                return Either::right($x);
            },
        );
        $this->assertTrue(Either::fix($result)->isLeft());
        $this->assertFalse($called);
    }

    public function testFlatten(): void
    {
        $result = $this->inst->flatten(Either::right(Either::right(42)));
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    // --- MonadError ---

    public function testRaiseError(): void
    {
        $result = $this->inst->raiseError('oops');
        $this->assertInstanceOf(Left::class, Either::fix($result));
        $either = Either::fix($result);
        $this->assertSame('oops', $either->match(fn($e) => $e, fn($a) => $a));
    }

    public function testHandleErrorWithLeft(): void
    {
        $result = $this->inst->handleErrorWith(
            Either::left('error'),
            fn(string $e) => Either::right(strlen($e)),
        );
        $this->assertSame(5, Either::fix($result)->getOrElse(0));
    }

    public function testHandleErrorWithRightPassesThrough(): void
    {
        $result = $this->inst->handleErrorWith(
            Either::right(42),
            fn(string $e) => Either::right(0),
        );
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    public function testHandleError(): void
    {
        $result = $this->inst->handleError(
            Either::left('error'),
            fn(string $e) => strlen($e),
        );
        $this->assertSame(5, Either::fix($result)->getOrElse(0));
    }

    public function testEnsurePass(): void
    {
        $result = $this->inst->ensure(
            Either::right(42),
            'must be positive',
            fn(int $x) => $x > 0,
        );
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    public function testEnsureFail(): void
    {
        $result = $this->inst->ensure(
            Either::right(-1),
            'must be positive',
            fn(int $x) => $x > 0,
        );
        $this->assertTrue(Either::fix($result)->isLeft());
    }

    public function testAttemptRight(): void
    {
        $result = $this->inst->attempt(Either::right(42));
        $inner = Either::fix($result)->getOrElse(null);
        $this->assertInstanceOf(Right::class, Either::fix($inner));
    }

    public function testAttemptLeft(): void
    {
        $result = $this->inst->attempt(Either::left('error'));
        $inner = Either::fix($result)->getOrElse(null);
        $this->assertInstanceOf(Left::class, Either::fix($inner));
    }

    // --- Bifunctor ---

    public function testBimapRight(): void
    {
        $result = $this->inst->bimap(
            Either::right(21),
            fn(string $e) => strtoupper($e),
            fn(int $a) => $a * 2,
        );
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    public function testBimapLeft(): void
    {
        $result = $this->inst->bimap(
            Either::left('error'),
            fn(string $e) => strtoupper($e),
            fn(int $a) => $a * 2,
        );
        $either = Either::fix($result);
        $this->assertSame('ERROR', $either->match(fn($e) => $e, fn($a) => $a));
    }

    public function testLeftMapLeft(): void
    {
        $result = $this->inst->leftMap(
            Either::left('error'),
            fn(string $e) => strtoupper($e),
        );
        $either = Either::fix($result);
        $this->assertSame('ERROR', $either->match(fn($e) => $e, fn($a) => $a));
    }

    public function testLeftMapRightPassesThrough(): void
    {
        $result = $this->inst->leftMap(
            Either::right(42),
            fn(string $e) => strtoupper($e),
        );
        $this->assertSame(42, Either::fix($result)->getOrElse(0));
    }

    // --- Foldable ---

    public function testFoldLeftRight(): void
    {
        $result = $this->inst->foldLeft(Either::right(10), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(15, $result);
    }

    public function testFoldLeftLeft(): void
    {
        $result = $this->inst->foldLeft(Either::left('error'), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(5, $result);
    }

    // --- Eq ---

    public function testEqRightRight(): void
    {
        $eq = new EitherEq(new StringEq(), new IntEq());
        $this->assertTrue($eq->eqv(Either::right(1), Either::right(1)));
        $this->assertFalse($eq->eqv(Either::right(1), Either::right(2)));
    }

    public function testEqLeftLeft(): void
    {
        $eq = new EitherEq(new StringEq(), new IntEq());
        $this->assertTrue($eq->eqv(Either::left('a'), Either::left('a')));
        $this->assertFalse($eq->eqv(Either::left('a'), Either::left('b')));
    }

    public function testEqLeftRight(): void
    {
        $eq = new EitherEq(new StringEq(), new IntEq());
        $this->assertFalse($eq->eqv(Either::left('a'), Either::right(1)));
        $this->assertFalse($eq->eqv(Either::right(1), Either::left('a')));
    }

    public function testEqNeqv(): void
    {
        $eq = new EitherEq(new StringEq(), new IntEq());
        $this->assertTrue($eq->neqv(Either::right(1), Either::right(2)));
        $this->assertFalse($eq->neqv(Either::right(1), Either::right(1)));
    }

    // --- Show ---

    public function testShowRight(): void
    {
        $show = new EitherShow(new StringShow(), new IntShow());
        $this->assertSame('Right(42)', $show->show(Either::right(42)));
    }

    public function testShowLeft(): void
    {
        $show = new EitherShow(new StringShow(), new IntShow());
        $this->assertSame('Left("error")', $show->show(Either::left('error')));
    }
}
