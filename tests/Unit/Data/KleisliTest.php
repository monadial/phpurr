<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Data\Kleisli;
use Phpurr\Cats\Data\KleisliKind;
use Phpurr\Cats\Data\Instances\KleisliInstances;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Some;
use Phpurr\Cats\Data\None;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;

final class KleisliTest extends TestCase
{
    private IdInstances $idM;
    private OptionInstances $optionM;

    protected function setUp(): void
    {
        $this->idM = new IdInstances();
        $this->optionM = new OptionInstances();
    }

    // ===== Creation =====

    public function testOfCreatesKleisli(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $this->assertInstanceOf(Kleisli::class, $k);
    }

    public function testRunExecutesWrappedFunction(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $result = Id::fix($k->run(21));
        $this->assertSame(42, $result->value);
    }

    public function testPureCreatesConstantKleisli(): void
    {
        $k = Kleisli::pure($this->idM, 42);
        // pure ignores the input and always returns Id::of(42)
        $result = Id::fix($k->run('anything'));
        $this->assertSame(42, $result->value);

        $result2 = Id::fix($k->run(999));
        $this->assertSame(42, $result2->value);
    }

    public function testAskCreatesIdentityKleisli(): void
    {
        $k = Kleisli::ask($this->idM);
        $result = Id::fix($k->run(42));
        $this->assertSame(42, $result->value);

        $result2 = Id::fix($k->run('hello'));
        $this->assertSame('hello', $result2->value);
    }

    public function testLiftMLiftsMonadicFunction(): void
    {
        $k = Kleisli::liftM($this->idM, fn(int $x) => $x * 2);
        $result = Id::fix($k->run(21));
        $this->assertSame(42, $result->value);
    }

    // ===== Map =====

    public function testMapTransformsOutput(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $mapped = $k->map($this->idM, fn(int $x) => $x + 1);

        $result = Id::fix($mapped->run(20));
        $this->assertSame(41, $result->value);
    }

    public function testMapComposition(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x));
        $composed = $k
            ->map($this->idM, fn(int $x) => $x * 2)
            ->map($this->idM, fn(int $x) => $x + 1);

        $result = Id::fix($composed->run(10));
        $this->assertSame(21, $result->value);
    }

    // ===== FlatMap =====

    public function testFlatMapComposesKleislis(): void
    {
        $double = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $result = $double->flatMap(
            $this->idM,
            fn(int $doubled) => Kleisli::of(fn(int $x) => Id::of($doubled + $x)),
        );

        // flatMap passes original input to both: first gets doubled, then fn gets doubled value
        // and produces a new Kleisli that also receives original input
        $output = Id::fix($result->run(10));
        // double(10) = 20, then fn(20) gets input 10 again => 20 + 10 = 30
        $this->assertSame(30, $output->value);
    }

    public function testFlatMapAssociativity(): void
    {
        $f = fn(int $a) => Kleisli::of(fn(int $x) => Id::of($a + $x));
        $g = fn(int $b) => Kleisli::of(fn(int $x) => Id::of($b * $x));

        $k = Kleisli::of(fn(int $x) => Id::of($x));

        // (k >>= f) >>= g  vs  k >>= (\a -> f(a) >>= g)
        $left = $k->flatMap($this->idM, $f)->flatMap($this->idM, $g);
        $right = $k->flatMap($this->idM, fn(int $a) => $f($a)->flatMap($this->idM, $g));

        $this->assertSame(
            Id::fix($left->run(5))->value,
            Id::fix($right->run(5))->value,
        );
    }

    // ===== AndThen (Kleisli composition) =====

    public function testAndThenComposesKleislis(): void
    {
        $double = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $addOne = Kleisli::of(fn(int $x) => Id::of($x + 1));

        $composed = $double->andThen($this->idM, $addOne);
        $result = Id::fix($composed->run(10));
        // double(10) = 20, addOne(20) = 21
        $this->assertSame(21, $result->value);
    }

    public function testAndThenAssociativity(): void
    {
        $f = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $g = Kleisli::of(fn(int $x) => Id::of($x + 1));
        $h = Kleisli::of(fn(int $x) => Id::of($x * $x));

        // (f >>> g) >>> h  vs  f >>> (g >>> h)
        $left = $f->andThen($this->idM, $g)->andThen($this->idM, $h);
        $right = $f->andThen($this->idM, $g->andThen($this->idM, $h));

        $this->assertSame(
            Id::fix($left->run(5))->value,
            Id::fix($right->run(5))->value,
        );
    }

    // ===== Compose (reverse of andThen) =====

    public function testComposeIsReverseOfAndThen(): void
    {
        $double = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $addOne = Kleisli::of(fn(int $x) => Id::of($x + 1));

        // addOne.compose(double) = double >>> addOne = double then addOne
        $composed = $addOne->compose($this->idM, $double);
        $result = Id::fix($composed->run(10));
        // double(10) = 20, addOne(20) = 21
        $this->assertSame(21, $result->value);
    }

    // ===== Local =====

    public function testLocalModifiesInput(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $localized = $k->local(fn(string $s) => strlen($s));

        $result = Id::fix($localized->run('hello'));
        // strlen('hello') = 5, then 5 * 2 = 10
        $this->assertSame(10, $result->value);
    }

    public function testLocalDoesNotAffectOriginal(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $k->local(fn(string $s) => strlen($s));

        // Original still works with int
        $result = Id::fix($k->run(10));
        $this->assertSame(20, $result->value);
    }

    // ===== AndThenF (map to monadic value) =====

    public function testAndThenFMapsResultToMonadicValue(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $chained = $k->andThenF($this->idM, fn(int $x) => Id::of($x + 1));

        $result = Id::fix($chained->run(10));
        // 10 * 2 = 20, then 20 + 1 = 21
        $this->assertSame(21, $result->value);
    }

    // ===== With Option monad =====

    public function testWithOptionSome(): void
    {
        $safeDivide = Kleisli::of(fn(int $x) => $x !== 0
            ? Option::some(100 / $x)
            : Option::none());

        $result = Option::fix($safeDivide->run(5));
        $this->assertTrue($result->isDefined());
        $this->assertSame(20, $result->getOrElse(0));
    }

    public function testWithOptionNone(): void
    {
        $safeDivide = Kleisli::of(fn(int $x) => $x !== 0
            ? Option::some(100 / $x)
            : Option::none());

        $result = Option::fix($safeDivide->run(0));
        $this->assertFalse($result->isDefined());
    }

    public function testMapWithOption(): void
    {
        $safeDivide = Kleisli::of(fn(int $x) => $x !== 0
            ? Option::some(100 / $x)
            : Option::none());

        $doubled = $safeDivide->map($this->optionM, fn(int $x) => $x * 2);

        $result = Option::fix($doubled->run(5));
        $this->assertSame(40, $result->getOrElse(0));

        // None propagates
        $noneResult = Option::fix($doubled->run(0));
        $this->assertFalse($noneResult->isDefined());
    }

    public function testFlatMapWithOption(): void
    {
        $safeDivide = Kleisli::of(fn(int $x) => $x !== 0
            ? Option::some(100 / $x)
            : Option::none());

        $safeHalve = fn(int $x) => Kleisli::of(fn(int $_) => $x > 1
            ? Option::some(intdiv($x, 2))
            : Option::none());

        $composed = $safeDivide->flatMap($this->optionM, $safeHalve);

        // 100/5 = 20, 20/2 = 10
        $result = Option::fix($composed->run(5));
        $this->assertSame(10, $result->getOrElse(0));

        // Division by zero -> None, flatMap short-circuits
        $noneResult = Option::fix($composed->run(0));
        $this->assertFalse($noneResult->isDefined());
    }

    public function testAndThenWithOption(): void
    {
        $parse = Kleisli::of(fn(string $s) => is_numeric($s)
            ? Option::some((int)$s)
            : Option::none());

        $safeDivide100 = Kleisli::of(fn(int $x) => $x !== 0
            ? Option::some(100 / $x)
            : Option::none());

        $composed = $parse->andThen($this->optionM, $safeDivide100);

        // "5" -> 5 -> 100/5 = 20
        $result = Option::fix($composed->run('5'));
        $this->assertSame(20, $result->getOrElse(0));

        // "0" -> 0 -> None
        $zeroResult = Option::fix($composed->run('0'));
        $this->assertFalse($zeroResult->isDefined());

        // "abc" -> None (short-circuits)
        $noneResult = Option::fix($composed->run('abc'));
        $this->assertFalse($noneResult->isDefined());
    }

    // ===== KleisliInstances =====

    public function testKleisliInstancesPure(): void
    {
        $instances = new KleisliInstances($this->idM);
        $k = $instances->pure(42);
        $this->assertInstanceOf(Kleisli::class, $k);

        $result = Id::fix($k->run('ignored'));
        $this->assertSame(42, $result->value);
    }

    public function testKleisliInstancesMap(): void
    {
        $instances = new KleisliInstances($this->idM);
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));

        $mapped = $instances->map($k, fn(int $x) => $x + 1);
        $this->assertInstanceOf(Kleisli::class, $mapped);

        $result = Id::fix(Kleisli::fix($mapped)->run(10));
        $this->assertSame(21, $result->value);
    }

    public function testKleisliInstancesFlatMap(): void
    {
        $instances = new KleisliInstances($this->idM);
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));

        $flatMapped = $instances->flatMap($k, fn(int $doubled) =>
            Kleisli::of(fn(int $x) => Id::of($doubled + $x)));

        $result = Id::fix(Kleisli::fix($flatMapped)->run(10));
        $this->assertSame(30, $result->value);
    }

    public function testKleisliInstancesAp(): void
    {
        $instances = new KleisliInstances($this->idM);
        $kf = Kleisli::of(fn(int $x) => Id::of(fn(int $a) => $a + $x));
        $ka = Kleisli::of(fn(int $x) => Id::of($x * 2));

        $applied = $instances->ap($kf, $ka);
        $result = Id::fix(Kleisli::fix($applied)->run(10));
        // kf(10) = fn($a) => $a + 10, ka(10) = 20, ap => 20 + 10 = 30
        $this->assertSame(30, $result->value);
    }

    public function testKleisliInstancesFlatten(): void
    {
        $instances = new KleisliInstances($this->idM);
        $kk = Kleisli::of(fn(int $x) => Id::of(
            Kleisli::of(fn(int $y) => Id::of($x + $y))
        ));

        $flattened = $instances->flatten($kk);
        $result = Id::fix(Kleisli::fix($flattened)->run(10));
        // outer: x=10, returns Kleisli(y => Id(10+y)), flatten runs inner with 10 => 20
        $this->assertSame(20, $result->value);
    }

    public function testKleisliInstancesMap2(): void
    {
        $instances = new KleisliInstances($this->idM);
        $ka = Kleisli::of(fn(int $x) => Id::of($x * 2));
        $kb = Kleisli::of(fn(int $x) => Id::of($x + 1));

        $combined = $instances->map2($ka, $kb, fn(int $a, int $b) => $a + $b);
        $result = Id::fix(Kleisli::fix($combined)->run(10));
        // ka(10) = 20, kb(10) = 11, 20 + 11 = 31
        $this->assertSame(31, $result->value);
    }

    public function testKleisliInstancesImap(): void
    {
        $instances = new KleisliInstances($this->idM);
        $k = Kleisli::of(fn(int $x) => Id::of($x * 2));

        $imapped = $instances->imap($k, fn(int $x) => (string)$x, fn(string $s) => (int)$s);
        $result = Id::fix(Kleisli::fix($imapped)->run(10));
        $this->assertSame('20', $result->value);
    }

    // ===== Monad Laws via KleisliInstances =====

    public function testLeftIdentityLaw(): void
    {
        $instances = new KleisliInstances($this->idM);
        $f = fn(int $a) => Kleisli::of(fn(int $x) => Id::of($a * $x));

        // flatMap(pure(a), f) === f(a)
        $left = $instances->flatMap($instances->pure(5), $f);
        $right = $f(5);

        $this->assertSame(
            Id::fix(Kleisli::fix($left)->run(3))->value,
            Id::fix($right->run(3))->value,
        );
    }

    public function testRightIdentityLaw(): void
    {
        $instances = new KleisliInstances($this->idM);
        $ka = Kleisli::of(fn(int $x) => Id::of($x * 2));

        // flatMap(fa, pure) === fa
        $left = $instances->flatMap($ka, fn(mixed $a) => $instances->pure($a));

        $this->assertSame(
            Id::fix(Kleisli::fix($left)->run(10))->value,
            Id::fix($ka->run(10))->value,
        );
    }

    public function testAssociativityLaw(): void
    {
        $instances = new KleisliInstances($this->idM);
        $ka = Kleisli::of(fn(int $x) => Id::of($x));
        $f = fn(int $a) => Kleisli::of(fn(int $x) => Id::of($a + $x));
        $g = fn(int $b) => Kleisli::of(fn(int $x) => Id::of($b * $x));

        // flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
        $left = $instances->flatMap($instances->flatMap($ka, $f), $g);
        $right = $instances->flatMap($ka, fn(int $a) =>
            $instances->flatMap($f($a), $g));

        $this->assertSame(
            Id::fix(Kleisli::fix($left)->run(5))->value,
            Id::fix(Kleisli::fix($right)->run(5))->value,
        );
    }

    // ===== KleisliInstances with Option =====

    public function testKleisliInstancesWithOptionPure(): void
    {
        $instances = new KleisliInstances($this->optionM);
        $k = $instances->pure(42);
        $result = Option::fix(Kleisli::fix($k)->run('anything'));
        $this->assertSame(42, $result->getOrElse(0));
    }

    public function testKleisliInstancesWithOptionFlatMapShortCircuits(): void
    {
        $instances = new KleisliInstances($this->optionM);
        $fail = Kleisli::of(fn(int $x) => Option::none());

        $composed = $instances->flatMap($fail, fn(int $a) =>
            Kleisli::of(fn(int $x) => Option::some($a + 1)));

        $result = Option::fix(Kleisli::fix($composed)->run(10));
        $this->assertFalse($result->isDefined());
    }

    // ===== TailRecM =====

    public function testTailRecMWithId(): void
    {
        $instances = new KleisliInstances($this->idM);

        // Sum from 1 to n using tailRecM
        $result = $instances->tailRecM(
            [0, 0], // [current, sum]
            fn(array $state) => Kleisli::of(function (int $n) use ($state) {
                [$current, $sum] = $state;
                if ($current >= $n) {
                    return Id::of(['right', $sum]);
                }
                $next = $current + 1;
                return Id::of(['left', [$next, $sum + $next]]);
            }),
        );

        $output = Id::fix(Kleisli::fix($result)->run(5));
        // 1+2+3+4+5 = 15
        $this->assertSame(15, $output->value);
    }

    // ===== Fix =====

    public function testFixDowncastsKind(): void
    {
        $k = Kleisli::of(fn(int $x) => Id::of($x));
        $fixed = Kleisli::fix($k);
        $this->assertInstanceOf(Kleisli::class, $fixed);
        $this->assertSame($k, $fixed);
    }

    // ===== Real-world composition scenario =====

    public function testKleisliCompositionPipeline(): void
    {
        // Parse string to int
        $parse = Kleisli::of(fn(string $s) => is_numeric($s)
            ? Option::some((int)$s)
            : Option::none());

        // Validate positive
        $validatePositive = Kleisli::of(fn(int $x) => $x > 0
            ? Option::some($x)
            : Option::none());

        // Double
        $double = Kleisli::of(fn(int $x) => Option::some($x * 2));

        // Compose pipeline: parse >>> validatePositive >>> double
        $pipeline = $parse
            ->andThen($this->optionM, $validatePositive)
            ->andThen($this->optionM, $double);

        // Happy path
        $result = Option::fix($pipeline->run('5'));
        $this->assertSame(10, $result->getOrElse(0));

        // Invalid number
        $this->assertFalse(Option::fix($pipeline->run('abc'))->isDefined());

        // Negative number
        $this->assertFalse(Option::fix($pipeline->run('-5'))->isDefined());
    }
}
