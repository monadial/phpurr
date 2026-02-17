<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Bootstrap;
use Phpurr\Cats\Data\Chain;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Option;

use function Phpurr\Cats\Syntax\as_;
use function Phpurr\Cats\Syntax\attempt_;
use function Phpurr\Cats\Syntax\combineK_;
use function Phpurr\Cats\Syntax\contains_;
use function Phpurr\Cats\Syntax\ensure_;
use function Phpurr\Cats\Syntax\exists_;
use function Phpurr\Cats\Syntax\fanout;
use function Phpurr\Cats\Syntax\filter_;
use function Phpurr\Cats\Syntax\flatMap;
use function Phpurr\Cats\Syntax\flatten_;
use function Phpurr\Cats\Syntax\fold_;
use function Phpurr\Cats\Syntax\foldLeft;
use function Phpurr\Cats\Syntax\forAll_;
use function Phpurr\Cats\Syntax\getOrElse;
use function Phpurr\Cats\Syntax\map;
use function Phpurr\Cats\Syntax\orElse_;
use function Phpurr\Cats\Syntax\pick;
use function Phpurr\Cats\Syntax\pipe;
use function Phpurr\Cats\Syntax\recover;
use function Phpurr\Cats\Syntax\size_;
use function Phpurr\Cats\Syntax\swap;
use function Phpurr\Cats\Syntax\tap;
use function Phpurr\Cats\Syntax\through;
use function Phpurr\Cats\Syntax\toList;
use function Phpurr\Cats\Syntax\transform;
use function Phpurr\Cats\Syntax\unless;
use function Phpurr\Cats\Syntax\void_;
use function Phpurr\Cats\Syntax\when;

/**
 * Tests for PHP 8.5 pipe operator (|>) syntax support.
 *
 * All tests use the native |> operator to demonstrate real pipe workflows.
 */
final class PipeSyntaxTest extends TestCase
{
    protected function setUp(): void
    {
        Bootstrap::reset();
        Bootstrap::register();
    }

    // -----------------------------------------------------------------
    // Core pipe patterns with |>
    // -----------------------------------------------------------------

    public function testPipeOperatorWithMap(): void
    {
        $result = Option::some(21)
            |> map(fn(int $x) => $x * 2)
            |> getOrElse(0);

        $this->assertSame(42, $result);
    }

    public function testPipeOperatorChain(): void
    {
        $result = Option::some(5)
            |> map(fn(int $x) => $x * 2)
            |> flatMap(fn(int $x) => $x > 5 ? Option::some($x) : Option::none())
            |> getOrElse(0);

        $this->assertSame(10, $result);
    }

    public function testPipeOperatorShortCircuits(): void
    {
        $result = Option::some(2)
            |> map(fn(int $x) => $x * 2)
            |> flatMap(fn(int $x) => $x > 5 ? Option::some($x) : Option::none())
            |> getOrElse(0);

        $this->assertSame(0, $result);
    }

    public function testPipeOperatorWithEither(): void
    {
        $result = Either::right(10)
            |> map(fn(int $x) => $x + 5)
            |> flatMap(fn(int $x) => $x > 10 ? Either::right($x) : Either::left('too small'))
            |> getOrElse('failed');

        $this->assertSame(15, $result);
    }

    public function testPipeOperatorEitherLeftPath(): void
    {
        $result = Either::left('error')
            |> map(fn(int $x) => $x * 2)
            |> getOrElse('default');

        $this->assertSame('default', $result);
    }

    // -----------------------------------------------------------------
    // PipeSyntax: tap, when, unless, transform, fanout, swap, pick, through
    // -----------------------------------------------------------------

    public function testTapExecutesSideEffect(): void
    {
        $sideEffect = null;
        $result = Option::some(42)
            |> tap(function (mixed $v) use (&$sideEffect): void {
                $sideEffect = $v;
            });

        $this->assertInstanceOf(Option::class, $result);
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
        $this->assertInstanceOf(Option::class, $sideEffect);
    }

    public function testTapWithScalar(): void
    {
        $captured = null;
        $result = 42
            |> tap(function (int $v) use (&$captured): void {
                $captured = $v;
            });

        $this->assertSame(42, $result);
        $this->assertSame(42, $captured);
    }

    public function testWhenTrueAppliesTransform(): void
    {
        $result = 5 |> when(true, fn(int $x) => $x * 2);

        $this->assertSame(10, $result);
    }

    public function testWhenFalsePassesThrough(): void
    {
        $result = 5 |> when(false, fn(int $x) => $x * 2);

        $this->assertSame(5, $result);
    }

    public function testUnlessFalseAppliesTransform(): void
    {
        $result = 5 |> unless(false, fn(int $x) => $x * 2);

        $this->assertSame(10, $result);
    }

    public function testUnlessTruePassesThrough(): void
    {
        $result = 5 |> unless(true, fn(int $x) => $x * 2);

        $this->assertSame(5, $result);
    }

    public function testTransform(): void
    {
        $result = 5 |> transform(fn(int $x) => $x * 3);

        $this->assertSame(15, $result);
    }

    public function testFanout(): void
    {
        $result = 5 |> fanout(fn(int $x) => $x * 2);

        $this->assertSame([5, 10], $result);
    }

    public function testSwap(): void
    {
        $result = [1, 2] |> swap();

        $this->assertSame([2, 1], $result);
    }

    public function testPickFromArray(): void
    {
        $result = ['name' => 'Alice', 'age' => 30] |> pick('name');

        $this->assertSame('Alice', $result);
    }

    public function testPickFromObject(): void
    {
        $obj = new class {
            public string $name = 'Bob';
        };
        $result = $obj |> pick('name');

        $this->assertSame('Bob', $result);
    }

    public function testThrough(): void
    {
        $result = 5
            |> through(
                fn(int $x) => $x + 1,
                fn(int $x) => $x * 2,
                fn(int $x) => $x - 3,
            );

        $this->assertSame(9, $result);
    }

    // -----------------------------------------------------------------
    // FunctorSyntax: as_, void_
    // -----------------------------------------------------------------

    public function testAsReplacesValue(): void
    {
        $result = Option::some(42)
            |> as_(true)
            |> getOrElse(false);

        $this->assertTrue($result);
    }

    public function testAsOnNone(): void
    {
        $result = Option::none()
            |> as_(true)
            |> getOrElse(false);

        $this->assertFalse($result);
    }

    public function testVoidReplacesWithNull(): void
    {
        $result = Option::some(42)
            |> void_()
            |> getOrElse('not null');

        $this->assertNull($result);
    }

    // -----------------------------------------------------------------
    // MonadSyntax: flatten_, filter_, recover, ensure_, attempt_, fold_, orElse_
    // -----------------------------------------------------------------

    public function testFlattenNestedOption(): void
    {
        $result = Option::some(Option::some(42))
            |> flatten_()
            |> getOrElse(0);

        $this->assertSame(42, $result);
    }

    public function testFlattenNestedNone(): void
    {
        $result = Option::some(Option::none())
            |> flatten_()
            |> getOrElse(0);

        $this->assertSame(0, $result);
    }

    public function testFilterPassesPredicate(): void
    {
        $result = Option::some(42)
            |> filter_(fn(int $x) => $x > 10)
            |> getOrElse(0);

        $this->assertSame(42, $result);
    }

    public function testFilterFailsPredicate(): void
    {
        $result = Option::some(5)
            |> filter_(fn(int $x) => $x > 10)
            |> getOrElse(0);

        $this->assertSame(0, $result);
    }

    public function testRecoverFromError(): void
    {
        $result = Either::left('error')
            |> recover(fn(string $e) => Either::right("recovered from: $e"))
            |> getOrElse('failed');

        $this->assertSame('recovered from: error', $result);
    }

    public function testRecoverNoOpOnSuccess(): void
    {
        $result = Either::right(42)
            |> recover(fn(string $e) => Either::right(0))
            |> getOrElse('failed');

        $this->assertSame(42, $result);
    }

    public function testEnsurePassesPredicate(): void
    {
        $result = Either::right(42)
            |> ensure_('too small', fn(int $x) => $x > 10)
            |> getOrElse('failed');

        $this->assertSame(42, $result);
    }

    public function testEnsureFailsPredicate(): void
    {
        $result = Either::right(5)
            |> ensure_('too small', fn(int $x) => $x > 10)
            |> getOrElse('failed');

        $this->assertSame('failed', $result);
    }

    public function testAttemptWrapsSuccess(): void
    {
        $result = Either::right(42) |> attempt_();

        $either = Either::fix($result);
        $this->assertTrue($either->isRight());
        $inner = $either->match(fn($e) => $e, fn($v) => $v);
        $this->assertInstanceOf(Either::class, $inner);
    }

    public function testFoldOption(): void
    {
        $someResult = Option::some(42) |> fold_(fn() => 'none', fn(int $x) => "got $x");
        $noneResult = Option::none() |> fold_(fn() => 'none', fn(int $x) => "got $x");

        $this->assertSame('got 42', $someResult);
        $this->assertSame('none', $noneResult);
    }

    public function testOrElseOnNone(): void
    {
        $result = Option::none()
            |> orElse_(fn() => Option::some(42))
            |> getOrElse(0);

        $this->assertSame(42, $result);
    }

    public function testOrElseOnSome(): void
    {
        $result = Option::some(10)
            |> orElse_(fn() => Option::some(42))
            |> getOrElse(0);

        $this->assertSame(10, $result);
    }

    // -----------------------------------------------------------------
    // FoldableSyntax: toList, exists_, forAll_, size_, contains_
    // -----------------------------------------------------------------

    public function testToListOnOption(): void
    {
        $result = Option::some(42) |> toList();

        $this->assertSame([42], $result);
    }

    public function testToListOnNone(): void
    {
        $result = Option::none() |> toList();

        $this->assertSame([], $result);
    }

    public function testToListOnChain(): void
    {
        $result = Chain::fromArray([1, 2, 3]) |> toList();

        $this->assertSame([1, 2, 3], $result);
    }

    public function testExistsTrue(): void
    {
        $result = Option::some(42) |> exists_(fn(int $x) => $x > 10);

        $this->assertTrue($result);
    }

    public function testExistsFalse(): void
    {
        $result = Option::some(5) |> exists_(fn(int $x) => $x > 10);

        $this->assertFalse($result);
    }

    public function testExistsOnEmpty(): void
    {
        $result = Option::none() |> exists_(fn(int $x) => $x > 0);

        $this->assertFalse($result);
    }

    public function testForAllTrue(): void
    {
        $result = Option::some(42) |> forAll_(fn(int $x) => $x > 10);

        $this->assertTrue($result);
    }

    public function testForAllOnEmpty(): void
    {
        $result = Option::none() |> forAll_(fn(int $x) => $x > 0);

        $this->assertTrue($result);
    }

    public function testSizeOption(): void
    {
        $this->assertSame(1, Option::some(42) |> size_());
        $this->assertSame(0, Option::none() |> size_());
    }

    public function testSizeChain(): void
    {
        $this->assertSame(3, Chain::fromArray([1, 2, 3]) |> size_());
    }

    public function testContainsTrue(): void
    {
        $this->assertTrue(Option::some(42) |> contains_(42));
    }

    public function testContainsFalse(): void
    {
        $this->assertFalse(Option::some(42) |> contains_(99));
    }

    public function testContainsOnEmpty(): void
    {
        $this->assertFalse(Option::none() |> contains_(42));
    }

    // -----------------------------------------------------------------
    // SemigroupKSyntax: combineK_
    // -----------------------------------------------------------------

    public function testCombineKOptions(): void
    {
        $result = Option::none()
            |> combineK_(Option::some(42))
            |> getOrElse(0);

        $this->assertSame(42, $result);
    }

    public function testCombineKBothSome(): void
    {
        $result = Option::some(1)
            |> combineK_(Option::some(42))
            |> getOrElse(0);

        $this->assertSame(1, $result);
    }

    // -----------------------------------------------------------------
    // Complex pipe workflows
    // -----------------------------------------------------------------

    public function testComplexOptionPipeline(): void
    {
        $result = Option::some(5)
            |> map(fn(int $x) => $x * 3)           // Some(15)
            |> filter_(fn(int $x) => $x > 10)       // Some(15)
            |> map(fn(int $x) => $x + 2)            // Some(17)
            |> flatMap(fn(int $x) => $x % 2 !== 0   // 17 is odd
                ? Option::some("odd: $x")
                : Option::none())
            |> getOrElse('even or empty');

        $this->assertSame('odd: 17', $result);
    }

    public function testComplexEitherPipeline(): void
    {
        $validate = fn(int $x): Either =>
            $x > 0 ? Either::right($x) : Either::left('must be positive');

        $result = Either::right(10)
            |> flatMap($validate)                           // Right(10)
            |> map(fn(int $x) => $x * 2)                   // Right(20)
            |> ensure_('too large', fn(int $x) => $x < 50) // Right(20)
            |> map(fn(int $x) => "result: $x")             // Right("result: 20")
            |> getOrElse('failed');

        $this->assertSame('result: 20', $result);
    }

    public function testPipeWithTapAndWhen(): void
    {
        $log = [];
        $isDebug = true;

        $result = 42
            |> when($isDebug, tap(function (int $v) use (&$log): void {
                $log[] = "debug: $v";
            }))
            |> transform(fn(int $x) => $x * 2);

        $this->assertSame(84, $result);
        $this->assertSame(['debug: 42'], $log);
    }

    public function testPipeWithFanoutAndThrough(): void
    {
        [$original, $doubled] = 21 |> fanout(fn(int $x) => $x * 2);

        $this->assertSame(21, $original);
        $this->assertSame(42, $doubled);
    }

    public function testChainFoldPipeline(): void
    {
        $sum = Chain::fromArray([1, 2, 3, 4, 5])
            |> foldLeft(0, fn(int $acc, int $x) => $acc + $x);

        $this->assertSame(15, $sum);
    }

    public function testBackwardCompatiblePipeFunction(): void
    {
        // pipe() function still works as before
        $result = pipe(
            Option::some(21),
            map(fn(int $x) => $x * 2),
            getOrElse(0),
        );

        $this->assertSame(42, $result);
    }
}
