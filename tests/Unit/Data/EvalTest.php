<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Eval_;
use Phpurr\Cats\Data\EvalKind;
use Phpurr\Cats\Data\EvalNow;
use Phpurr\Cats\Data\EvalLater;
use Phpurr\Cats\Data\EvalAlways;

final class EvalTest extends TestCase
{
    public function testNowReturnsValueImmediately(): void
    {
        $eval = Eval_::now(42);
        $this->assertInstanceOf(EvalNow::class, $eval);
        $this->assertSame(42, $eval->value());
    }

    public function testLaterIsLazyAndMemoized(): void
    {
        $count = 0;
        $eval = Eval_::later(function () use (&$count) {
            $count++;
            return 42;
        });

        $this->assertSame(0, $count);
        $this->assertSame(42, $eval->value());
        $this->assertSame(1, $count);
        $this->assertSame(42, $eval->value());
        $this->assertSame(1, $count); // memoized — still 1
    }

    public function testAlwaysIsLazyNotMemoized(): void
    {
        $count = 0;
        $eval = Eval_::always(function () use (&$count) {
            $count++;
            return 42;
        });

        $this->assertSame(42, $eval->value());
        $this->assertSame(42, $eval->value());
        $this->assertSame(2, $count); // not memoized — called twice
    }

    public function testMap(): void
    {
        $eval = Eval_::now(21)->map(fn(int $x) => $x * 2);
        $this->assertSame(42, $eval->value());
    }

    public function testFlatMap(): void
    {
        $eval = Eval_::now(21)->flatMap(fn(int $x) => Eval_::now($x * 2));
        $this->assertSame(42, $eval->value());
    }

    public function testMapComposition(): void
    {
        $eval = Eval_::now(5)
            ->map(fn(int $x) => $x + 1)
            ->map(fn(int $x) => $x * 2)
            ->map(fn(int $x) => $x - 3);
        $this->assertSame(9, $eval->value()); // ((5+1)*2)-3 = 9
    }

    public function testFlatMapChain(): void
    {
        $eval = Eval_::now(1)
            ->flatMap(fn(int $x) => Eval_::now($x + 1))
            ->flatMap(fn(int $x) => Eval_::now($x * 3))
            ->flatMap(fn(int $x) => Eval_::now($x - 1));
        $this->assertSame(5, $eval->value()); // ((1+1)*3)-1 = 5
    }

    public function testDeferIsStackSafe(): void
    {
        // Build a deep chain of Defer -> map -> Defer -> map -> ...
        $eval = Eval_::now(0);
        for ($i = 0; $i < 10000; $i++) {
            $captured = $eval;
            $eval = Eval_::defer(fn() => $captured->map(fn(int $x) => $x + 1));
        }

        $this->assertSame(10000, $eval->value());
    }

    public function testFlatMapIsStackSafe(): void
    {
        // Deep flatMap chain
        $eval = Eval_::now(0);
        for ($i = 0; $i < 10000; $i++) {
            $eval = $eval->flatMap(fn(int $x) => Eval_::now($x + 1));
        }

        $this->assertSame(10000, $eval->value());
    }

    public function testImplementsKind(): void
    {
        $eval = Eval_::now(42);
        $this->assertInstanceOf(Kind::class, $eval);
    }

    public function testFix(): void
    {
        /** @var Kind<EvalKind, int> $kind */
        $kind = Eval_::now(42);
        $eval = Eval_::fix($kind);
        $this->assertSame(42, $eval->value());
    }

    public function testDeferWithLater(): void
    {
        $count = 0;
        $eval = Eval_::defer(function () use (&$count) {
            $count++;
            return Eval_::later(function () use (&$count) {
                $count++;
                return 42;
            });
        });

        $this->assertSame(0, $count);
        $this->assertSame(42, $eval->value());
        $this->assertSame(2, $count);
    }
}
