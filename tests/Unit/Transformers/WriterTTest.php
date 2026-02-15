<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Transformers;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Transformers\WriterT;
use Phpurr\Cats\Transformers\WriterTKind;
use Phpurr\Cats\Transformers\Instances\WriterTInstances;

final class WriterTTest extends TestCase
{
    private IdInstances $idMonad;

    /** @var callable(string, string): string */
    private mixed $strCombine;
    private string $strEmpty;

    /** @var callable(array, array): array */
    private mixed $arrCombine;
    private array $arrEmpty;

    protected function setUp(): void
    {
        $this->idMonad = new IdInstances();
        $this->strCombine = fn(string $a, string $b): string => $a . $b;
        $this->strEmpty = '';
        $this->arrCombine = fn(array $a, array $b): array => array_merge($a, $b);
        $this->arrEmpty = [];
    }

    // -------------------------------------------------------
    // Helper: extract (A, W) pair from WriterT<Id, W, A>
    // -------------------------------------------------------

    /**
     * @return array{0: mixed, 1: mixed}
     */
    private function extract(WriterT $wt): array
    {
        return Id::fix($wt->value())->value;
    }

    // -------------------------------------------------------
    // Construction
    // -------------------------------------------------------

    public function testOfWrapsKindOfPair(): void
    {
        $inner = Id::of([42, 'log']);
        $wt = WriterT::of($inner);

        $this->assertInstanceOf(WriterT::class, $wt);
        $this->assertInstanceOf(Kind::class, $wt);
    }

    public function testPureLiftsValueWithEmptyLog(): void
    {
        $wt = WriterT::pure($this->idMonad, '', 42);
        $pair = $this->extract($wt);

        $this->assertSame(42, $pair[0]);
        $this->assertSame('', $pair[1]);
    }

    public function testTellWritesToLogWithNullValue(): void
    {
        $wt = WriterT::tell($this->idMonad, 'hello');
        $pair = $this->extract($wt);

        $this->assertNull($pair[0]);
        $this->assertSame('hello', $pair[1]);
    }

    public function testLiftFLiftsKindFAWithEmptyLog(): void
    {
        $fa = Id::of(42);
        $wt = WriterT::liftF($this->idMonad, '', $fa);
        $pair = $this->extract($wt);

        $this->assertSame(42, $pair[0]);
        $this->assertSame('', $pair[1]);
    }

    public function testFixDowncasts(): void
    {
        $wt = WriterT::pure($this->idMonad, '', 42);
        /** @var Kind $kind */
        $kind = $wt;
        $fixed = WriterT::fix($kind);
        $this->assertInstanceOf(WriterT::class, $fixed);
    }

    public function testBrand(): void
    {
        $this->assertSame(WriterTKind::class, WriterT::brand());
    }

    // -------------------------------------------------------
    // value / run
    // -------------------------------------------------------

    public function testValueUnwrapsToKindOfPair(): void
    {
        $inner = Id::of([42, 'log']);
        $wt = WriterT::of($inner);

        $this->assertInstanceOf(Kind::class, $wt->value());
        $pair = Id::fix($wt->value())->value;
        $this->assertSame(42, $pair[0]);
        $this->assertSame('log', $pair[1]);
    }

    public function testRunIsAliasForValue(): void
    {
        $wt = WriterT::pure($this->idMonad, '', 42);

        $this->assertSame($wt->value(), $wt->run());
    }

    // -------------------------------------------------------
    // written / runA
    // -------------------------------------------------------

    public function testWrittenExtractsJustTheLog(): void
    {
        $wt = WriterT::of(Id::of([42, 'some-log']));
        $log = Id::fix($wt->written($this->idMonad))->value;

        $this->assertSame('some-log', $log);
    }

    public function testRunAExtractsJustTheValue(): void
    {
        $wt = WriterT::of(Id::of([42, 'some-log']));
        $value = Id::fix($wt->runA($this->idMonad))->value;

        $this->assertSame(42, $value);
    }

    // -------------------------------------------------------
    // map
    // -------------------------------------------------------

    public function testMapOverValue(): void
    {
        $wt = WriterT::of(Id::of([10, 'log']));
        $mapped = $wt->map($this->idMonad, fn(int $x) => $x * 2);
        $pair = $this->extract($mapped);

        $this->assertSame(20, $pair[0]);
        $this->assertSame('log', $pair[1]);
    }

    public function testMapPreservesLog(): void
    {
        $wt = WriterT::of(Id::of([5, 'important']));
        $mapped = $wt->map($this->idMonad, fn(int $x) => $x + 1);
        $pair = $this->extract($mapped);

        $this->assertSame(6, $pair[0]);
        $this->assertSame('important', $pair[1]);
    }

    // -------------------------------------------------------
    // flatMap
    // -------------------------------------------------------

    public function testFlatMapCombinesLogs(): void
    {
        $wt = WriterT::of(Id::of([10, 'first']));
        $result = $wt->flatMap(
            $this->idMonad,
            $this->strCombine,
            fn(int $x) => WriterT::of(Id::of([$x + 5, '-second'])),
        );
        $pair = $this->extract($result);

        $this->assertSame(15, $pair[0]);
        $this->assertSame('first-second', $pair[1]);
    }

    public function testFlatMapChaining(): void
    {
        $wt = WriterT::of(Id::of([1, 'a']));
        $result = $wt
            ->flatMap(
                $this->idMonad,
                $this->strCombine,
                fn(int $x) => WriterT::of(Id::of([$x + 1, 'b'])),
            )
            ->flatMap(
                $this->idMonad,
                $this->strCombine,
                fn(int $x) => WriterT::of(Id::of([$x + 1, 'c'])),
            );
        $pair = $this->extract($result);

        $this->assertSame(3, $pair[0]);
        $this->assertSame('abc', $pair[1]);
    }

    public function testFlatMapWithArrayLog(): void
    {
        $wt = WriterT::of(Id::of([10, ['step1']]));
        $result = $wt->flatMap(
            $this->idMonad,
            $this->arrCombine,
            fn(int $x) => WriterT::of(Id::of([$x * 2, ['step2']])),
        );
        $pair = $this->extract($result);

        $this->assertSame(20, $pair[0]);
        $this->assertSame(['step1', 'step2'], $pair[1]);
    }

    // -------------------------------------------------------
    // mapWritten
    // -------------------------------------------------------

    public function testMapWrittenTransformsLog(): void
    {
        $wt = WriterT::of(Id::of([42, 'hello']));
        $mapped = $wt->mapWritten($this->idMonad, fn(string $w) => strtoupper($w));
        $pair = $this->extract($mapped);

        $this->assertSame(42, $pair[0]);
        $this->assertSame('HELLO', $pair[1]);
    }

    public function testMapWrittenDoesNotAffectValue(): void
    {
        $wt = WriterT::of(Id::of([42, 'hello']));
        $mapped = $wt->mapWritten($this->idMonad, fn(string $w) => $w . '!');
        $pair = $this->extract($mapped);

        $this->assertSame(42, $pair[0]);
        $this->assertSame('hello!', $pair[1]);
    }

    // -------------------------------------------------------
    // mapBoth
    // -------------------------------------------------------

    public function testMapBothTransformsValueAndLog(): void
    {
        $wt = WriterT::of(Id::of([10, 'log']));
        $mapped = $wt->mapBoth($this->idMonad, fn(int $a, string $w) => [$a * 3, $w . '-mapped']);
        $pair = $this->extract($mapped);

        $this->assertSame(30, $pair[0]);
        $this->assertSame('log-mapped', $pair[1]);
    }

    // -------------------------------------------------------
    // mapK — natural transformation on F
    // -------------------------------------------------------

    public function testMapKTransformsOuterEffect(): void
    {
        // Id -> Option via natural transformation
        $wt = WriterT::of(Id::of([42, 'log']));
        $transformed = $wt->mapK(fn(Kind $idKind) => Option::some(Id::fix($idKind)->value));

        $option = Option::fix($transformed->value());
        $this->assertInstanceOf(Some::class, $option);
        $pair = $option->getOrElse(null);
        $this->assertSame(42, $pair[0]);
        $this->assertSame('log', $pair[1]);
    }

    // -------------------------------------------------------
    // reset
    // -------------------------------------------------------

    public function testResetClearsLogToEmpty(): void
    {
        $wt = WriterT::of(Id::of([42, 'some-log']));
        $reset = $wt->reset($this->idMonad, '');
        $pair = $this->extract($reset);

        $this->assertSame(42, $pair[0]);
        $this->assertSame('', $pair[1]);
    }

    public function testResetWithArrayLog(): void
    {
        $wt = WriterT::of(Id::of([42, ['entry1', 'entry2']]));
        $reset = $wt->reset($this->idMonad, []);
        $pair = $this->extract($reset);

        $this->assertSame(42, $pair[0]);
        $this->assertSame([], $pair[1]);
    }

    // -------------------------------------------------------
    // WriterTInstances — Monad
    // -------------------------------------------------------

    public function testInstancesPure(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $wt = WriterT::fix($instances->pure(42));
        $pair = $this->extract($wt);

        $this->assertSame(42, $pair[0]);
        $this->assertSame('', $pair[1]);
    }

    public function testInstancesMap(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $wt = $instances->pure(10);
        $mapped = $instances->map($wt, fn(int $x) => $x * 3);
        $pair = $this->extract(WriterT::fix($mapped));

        $this->assertSame(30, $pair[0]);
        $this->assertSame('', $pair[1]);
    }

    public function testInstancesFlatMap(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $wt = WriterT::of(Id::of([10, 'first']));
        $result = $instances->flatMap(
            $wt,
            fn(int $x) => WriterT::of(Id::of([$x + 7, '-second'])),
        );
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(17, $pair[0]);
        $this->assertSame('first-second', $pair[1]);
    }

    public function testInstancesFlatten(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $inner = WriterT::of(Id::of([42, 'inner']));
        $outer = WriterT::of(Id::of([$inner, 'outer']));

        $result = $instances->flatten($outer);
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(42, $pair[0]);
        $this->assertSame('outerinner', $pair[1]);
    }

    public function testInstancesAp(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $ff = WriterT::of(Id::of([fn(int $x) => $x * 2, 'fn-']));
        $fa = WriterT::of(Id::of([21, 'arg']));

        $result = $instances->ap($ff, $fa);
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(42, $pair[0]);
        $this->assertSame('fn-arg', $pair[1]);
    }

    public function testInstancesMap2(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $fa = WriterT::of(Id::of([10, 'a']));
        $fb = WriterT::of(Id::of([20, 'b']));

        $result = $instances->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(30, $pair[0]);
        $this->assertSame('ab', $pair[1]);
    }

    public function testInstancesImap(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $wt = WriterT::of(Id::of([42, 'log']));
        $result = $instances->imap($wt, fn(int $x) => (string) $x, fn(string $s) => (int) $s);
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame('42', $pair[0]);
        $this->assertSame('log', $pair[1]);
    }

    // -------------------------------------------------------
    // WriterTInstances — tailRecM
    // -------------------------------------------------------

    public function testInstancesTailRecM(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);

        // Count from 0 to 5, accumulating log
        $result = $instances->tailRecM(0, function (int $n) {
            if ($n >= 5) {
                return WriterT::of(Id::of([['right', $n], "done"]));
            }
            return WriterT::of(Id::of([['left', $n + 1], "step($n)"]));
        });
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(5, $pair[0]);
        $this->assertSame('step(0)step(1)step(2)step(3)step(4)done', $pair[1]);
    }

    // -------------------------------------------------------
    // Monad Laws
    // -------------------------------------------------------

    public function testMonadLeftIdentity(): void
    {
        // flatMap(pure(a), f) === f(a)
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $a = 42;
        $f = fn(int $x) => WriterT::of(Id::of([$x * 2, 'doubled']));

        $lhs = $instances->flatMap($instances->pure($a), $f);
        $rhs = $f($a);

        $this->assertSame(
            $this->extract(WriterT::fix($lhs)),
            $this->extract(WriterT::fix($rhs)),
        );
    }

    public function testMonadRightIdentity(): void
    {
        // flatMap(fa, pure) === fa
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $fa = WriterT::of(Id::of([42, 'log']));

        $lhs = $instances->flatMap($fa, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            $this->extract(WriterT::fix($lhs)),
            $this->extract(WriterT::fix($fa)),
        );
    }

    public function testMonadAssociativity(): void
    {
        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);
        $fa = WriterT::of(Id::of([5, 'init']));
        $f = fn(int $x) => WriterT::of(Id::of([$x * 2, '-f']));
        $g = fn(int $x) => WriterT::of(Id::of([$x + 3, '-g']));

        $lhs = $instances->flatMap($instances->flatMap($fa, $f), $g);
        $rhs = $instances->flatMap($fa, fn(int $a) => $instances->flatMap($f($a), $g));

        $this->assertSame(
            $this->extract(WriterT::fix($lhs)),
            $this->extract(WriterT::fix($rhs)),
        );
    }

    // -------------------------------------------------------
    // Log accumulation scenarios
    // -------------------------------------------------------

    public function testStringLogAccumulation(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->strCombine, $this->strEmpty);

        $result = $instances->flatMap(
            WriterT::tell($this->idMonad, 'hello'),
            fn() => $instances->flatMap(
                WriterT::tell($this->idMonad, ' world'),
                fn() => $instances->pure(42),
            ),
        );
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(42, $pair[0]);
        $this->assertSame('hello world', $pair[1]);
    }

    public function testArrayLogAccumulation(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->arrCombine, $this->arrEmpty);

        $result = $instances->flatMap(
            WriterT::tell($this->idMonad, ['step 1']),
            fn() => $instances->flatMap(
                WriterT::tell($this->idMonad, ['step 2']),
                fn() => $instances->flatMap(
                    WriterT::tell($this->idMonad, ['step 3']),
                    fn() => $instances->pure('done'),
                ),
            ),
        );
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame('done', $pair[0]);
        $this->assertSame(['step 1', 'step 2', 'step 3'], $pair[1]);
    }

    public function testComputationWithLogTracking(): void
    {
        $instances = new WriterTInstances($this->idMonad, $this->arrCombine, $this->arrEmpty);

        // Simulate a computation that logs each step
        $addWithLog = fn(int $x, int $y) => WriterT::of(
            Id::of([$x + $y, ["added $x + $y = " . ($x + $y)]]),
        );

        $result = $instances->flatMap(
            $addWithLog(1, 2),
            fn(int $sum1) => $instances->flatMap(
                $addWithLog($sum1, 3),
                fn(int $sum2) => $addWithLog($sum2, 4),
            ),
        );
        $pair = $this->extract(WriterT::fix($result));

        $this->assertSame(10, $pair[0]);
        $this->assertSame([
            'added 1 + 2 = 3',
            'added 3 + 3 = 6',
            'added 6 + 4 = 10',
        ], $pair[1]);
    }

    // -------------------------------------------------------
    // Edge cases
    // -------------------------------------------------------

    public function testWithNullValue(): void
    {
        $wt = WriterT::of(Id::of([null, 'log']));
        $pair = $this->extract($wt);

        $this->assertNull($pair[0]);
        $this->assertSame('log', $pair[1]);
    }

    public function testPureWithArrayMonoid(): void
    {
        $wt = WriterT::pure($this->idMonad, [], 42);
        $pair = $this->extract($wt);

        $this->assertSame(42, $pair[0]);
        $this->assertSame([], $pair[1]);
    }

    public function testTellWithArrayLog(): void
    {
        $wt = WriterT::tell($this->idMonad, ['entry']);
        $pair = $this->extract($wt);

        $this->assertNull($pair[0]);
        $this->assertSame(['entry'], $pair[1]);
    }

    public function testLiftFWithArrayMonoid(): void
    {
        $fa = Id::of(42);
        $wt = WriterT::liftF($this->idMonad, [], $fa);
        $pair = $this->extract($wt);

        $this->assertSame(42, $pair[0]);
        $this->assertSame([], $pair[1]);
    }
}
