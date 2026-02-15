<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Const_;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\ConstInstances;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Kernel\Instances\IntSumMonoid;
use Phpurr\Cats\Kernel\Instances\StringMonoid;

final class ConstInstancesTest extends TestCase
{
    private ConstInstances $intInst;
    private ConstInstances $strInst;

    protected function setUp(): void
    {
        $this->intInst = new ConstInstances(new IntSumMonoid());
        $this->strInst = new ConstInstances(new StringMonoid());
    }

    // --- Functor ---

    public function testMapPreservesValue(): void
    {
        // map should ignore the function (A is phantom) and return same C value
        $c = Const_::of(42);
        $result = $this->intInst->map($c, fn(mixed $x) => $x * 2);
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    public function testMapWithString(): void
    {
        $c = Const_::of('hello');
        $result = $this->strInst->map($c, fn(mixed $x) => strtoupper($x));
        $this->assertSame('hello', Const_::fix($result)->getConst());
    }

    // --- Functor law: identity ---

    public function testFunctorIdentity(): void
    {
        $c = Const_::of(42);
        $result = $this->intInst->map($c, fn(mixed $x) => $x);
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    // --- Functor law: composition ---

    public function testFunctorComposition(): void
    {
        $c = Const_::of(42);
        $f = fn(mixed $x) => $x * 2;
        $g = fn(mixed $x) => $x + 1;
        $result1 = $this->intInst->map($this->intInst->map($c, $f), $g);
        $result2 = $this->intInst->map($c, fn(mixed $x) => $g($f($x)));
        $this->assertSame(
            Const_::fix($result1)->getConst(),
            Const_::fix($result2)->getConst(),
        );
    }

    // --- Invariant ---

    public function testImap(): void
    {
        $c = Const_::of(42);
        $result = $this->intInst->imap(
            $c,
            fn(mixed $x) => $x * 2,
            fn(mixed $x) => intdiv($x, 2),
        );
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    // --- Applicative ---

    public function testPureWithIntMonoid(): void
    {
        $result = $this->intInst->pure('anything');
        // pure uses monoid->empty(), which is 0 for IntSumMonoid
        $this->assertSame(0, Const_::fix($result)->getConst());
    }

    public function testPureWithStringMonoid(): void
    {
        $result = $this->strInst->pure(42);
        // pure uses monoid->empty(), which is '' for StringMonoid
        $this->assertSame('', Const_::fix($result)->getConst());
    }

    // --- Apply ---

    public function testApCombinesValues(): void
    {
        $ff = Const_::of(10);
        $fa = Const_::of(32);
        $result = $this->intInst->ap($ff, $fa);
        // ap combines via monoid: 10 + 32 = 42
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    public function testApWithStringMonoid(): void
    {
        $ff = Const_::of('hello');
        $fa = Const_::of(' world');
        $result = $this->strInst->ap($ff, $fa);
        $this->assertSame('hello world', Const_::fix($result)->getConst());
    }

    public function testApWithPure(): void
    {
        $fa = Const_::of(42);
        $ff = $this->intInst->pure(fn(int $x) => $x * 2);
        $result = $this->intInst->ap($ff, $fa);
        // pure gives 0, ap combines: 0 + 42 = 42
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    public function testMap2CombinesValues(): void
    {
        $fa = Const_::of(10);
        $fb = Const_::of(32);
        $result = $this->intInst->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        // map2 combines the C values: 10 + 32 = 42
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    public function testMap2WithStringMonoid(): void
    {
        $fa = Const_::of('foo');
        $fb = Const_::of('bar');
        $result = $this->strInst->map2($fa, $fb, fn(string $a, string $b) => "$a-$b");
        // The function is ignored; values are combined via StringMonoid
        $this->assertSame('foobar', Const_::fix($result)->getConst());
    }

    // --- Applicative law: identity ---

    public function testApplicativeIdentity(): void
    {
        $fa = Const_::of(42);
        $pureId = $this->intInst->pure(fn(mixed $x) => $x);
        $result = $this->intInst->ap($pureId, $fa);
        // pure gives 0, so combine(0, 42) = 42
        $this->assertSame(42, Const_::fix($result)->getConst());
    }

    // --- Foldable ---

    public function testFoldLeftReturnsInitial(): void
    {
        $c = Const_::of(99);
        $result = $this->intInst->foldLeft($c, 0, fn(int $b, int $a) => $b + $a);
        // Const_ holds C, not A; nothing to fold -> return initial
        $this->assertSame(0, $result);
    }

    public function testFoldLeftWithNonZeroInitial(): void
    {
        $c = Const_::of(99);
        $result = $this->intInst->foldLeft($c, 42, fn(int $b, int $a) => $b + $a);
        $this->assertSame(42, $result);
    }

    public function testFoldRightReturnsInitial(): void
    {
        $c = Const_::of(99);
        $result = $this->intInst->foldRight($c, 0, fn(int $a, int $lb) => $a + $lb);
        $this->assertSame(0, $result);
    }

    public function testFoldRightWithNonZeroInitial(): void
    {
        $c = Const_::of(99);
        $result = $this->intInst->foldRight($c, 'init', fn(string $a, string $lb) => $a . $lb);
        $this->assertSame('init', $result);
    }

    // --- Traverse ---

    public function testTraverse(): void
    {
        $idInst = new IdInstances();
        $c = Const_::of(42);
        // traverse applies f to the A values, but there are none (A is phantom)
        // So result is G.pure(Const_(42)) = Id(Const_(42))
        $result = $this->intInst->traverse($idInst, $c, fn(mixed $a) => Id::of($a * 2));
        $inner = Const_::fix(Id::fix($result)->value);
        $this->assertSame(42, $inner->getConst());
    }

    public function testSequence(): void
    {
        $idInst = new IdInstances();
        $c = Const_::of(42);
        $result = $this->intInst->sequence($idInst, $c);
        $inner = Const_::fix(Id::fix($result)->value);
        $this->assertSame(42, $inner->getConst());
    }

    // --- Multiple operations ---

    public function testMultipleApAccumulates(): void
    {
        // Simulate traversing a 3-element structure with Const_ to accumulate
        $a = Const_::of(10);
        $b = Const_::of(20);
        $c = Const_::of(12);
        $ab = $this->intInst->ap($this->intInst->ap(
            $this->intInst->map($a, fn(mixed $x) => fn(mixed $y) => fn(mixed $z) => null),
            $b,
        ), $c);
        // 10 + 20 + 12 = 42
        $this->assertSame(42, Const_::fix($ab)->getConst());
    }
}
