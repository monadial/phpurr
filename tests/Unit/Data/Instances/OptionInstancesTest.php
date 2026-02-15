<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Data\Instances\OptionEq;
use Phpurr\Cats\Data\Instances\OptionShow;
use Phpurr\Cats\Kernel\Instances\IntEq;
use Phpurr\Cats\Kernel\Instances\IntShow;

final class OptionInstancesTest extends TestCase
{
    private OptionInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new OptionInstances();
    }

    // --- Functor ---

    public function testMapSome(): void
    {
        $result = $this->inst->map(Option::some(21), fn(int $x) => $x * 2);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testMapNone(): void
    {
        $result = $this->inst->map(Option::none(), fn(int $x) => $x * 2);
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    // --- Apply ---

    public function testApSomeSome(): void
    {
        $ff = Option::some(fn(int $x) => $x * 2);
        $fa = Option::some(21);
        $result = $this->inst->ap($ff, $fa);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testApNoneValue(): void
    {
        $ff = Option::none();
        $fa = Option::some(21);
        $result = $this->inst->ap($ff, $fa);
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testApSomeNone(): void
    {
        $ff = Option::some(fn(int $x) => $x * 2);
        $fa = Option::none();
        $result = $this->inst->ap($ff, $fa);
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testMap2(): void
    {
        $result = $this->inst->map2(
            Option::some(10),
            Option::some(32),
            fn(int $a, int $b) => $a + $b,
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    // --- FlatMap ---

    public function testFlatMapSome(): void
    {
        $result = $this->inst->flatMap(
            Option::some(21),
            fn(int $x) => Option::some($x * 2),
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testFlatMapNoneShortCircuits(): void
    {
        $called = false;
        $result = $this->inst->flatMap(
            Option::none(),
            function (int $x) use (&$called) {
                $called = true;
                return Option::some($x);
            },
        );
        $this->assertTrue(Option::fix($result)->isEmpty());
        $this->assertFalse($called);
    }

    public function testFlatten(): void
    {
        $result = $this->inst->flatten(Option::some(Option::some(42)));
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    // --- MonadError ---

    public function testRaiseError(): void
    {
        $result = $this->inst->raiseError(None::instance());
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testHandleErrorWith(): void
    {
        $result = $this->inst->handleErrorWith(
            Option::none(),
            fn(mixed $_) => Option::some(42),
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testHandleErrorWithSomePassesThrough(): void
    {
        $result = $this->inst->handleErrorWith(
            Option::some(42),
            fn(mixed $_) => Option::some(0),
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    // --- Foldable ---

    public function testFoldLeftSome(): void
    {
        $result = $this->inst->foldLeft(Option::some(10), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(15, $result);
    }

    public function testFoldLeftNone(): void
    {
        $result = $this->inst->foldLeft(Option::none(), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(5, $result);
    }

    // --- Alternative (SemigroupK + MonoidK) ---

    public function testCombineKSomeSome(): void
    {
        $result = $this->inst->combineK(Option::some(1), Option::some(2));
        $this->assertSame(1, Option::fix($result)->getOrElse(0));
    }

    public function testCombineKNoneSome(): void
    {
        $result = $this->inst->combineK(Option::none(), Option::some(2));
        $this->assertSame(2, Option::fix($result)->getOrElse(0));
    }

    public function testEmptyK(): void
    {
        $result = $this->inst->emptyK();
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    // --- Eq ---

    public function testOptionEq(): void
    {
        $eq = new OptionEq(new IntEq());
        $this->assertTrue($eq->eqv(Option::some(1), Option::some(1)));
        $this->assertFalse($eq->eqv(Option::some(1), Option::some(2)));
        $this->assertTrue($eq->eqv(Option::none(), Option::none()));
        $this->assertFalse($eq->eqv(Option::some(1), Option::none()));
        $this->assertFalse($eq->eqv(Option::none(), Option::some(1)));
    }

    // --- Show ---

    public function testOptionShow(): void
    {
        $show = new OptionShow(new IntShow());
        $this->assertSame('Some(42)', $show->show(Option::some(42)));
        $this->assertSame('None', $show->show(Option::none()));
    }
}
