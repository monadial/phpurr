<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Free;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Kernel\Instances\IntSumMonoid;
use Phpurr\Cats\Kernel\Instances\ArrayMonoid;
use Phpurr\Cats\Free\FreeApplicative;
use Phpurr\Cats\Free\FreeApplicativeKind;
use Phpurr\Cats\Free\Instances\FreeApplicativeInstances;

final class FreeApplicativeTest extends TestCase
{
    private IdInstances $idM;
    private FreeApplicativeInstances $inst;

    protected function setUp(): void
    {
        $this->idM = new IdInstances();
        $this->inst = new FreeApplicativeInstances();
    }

    /**
     * Helper: interpret a FreeApplicative into Id via identity nt.
     */
    private function runFA(FreeApplicative $fa): mixed
    {
        return Id::fix($fa->foldMap($this->idM, fn(Kind $k) => $k))->value;
    }

    // --- Constructors ---

    public function testPureCreation(): void
    {
        $fa = FreeApplicative::pure(42);
        $this->assertTrue($fa->isPure());
    }

    public function testLiftCreation(): void
    {
        $fa = FreeApplicative::lift(Id::of(42));
        $this->assertTrue($fa->isLift());
    }

    // --- Kind / Brand ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, FreeApplicative::pure(42));
    }

    public function testBrand(): void
    {
        $this->assertSame(FreeApplicativeKind::class, FreeApplicative::brand());
    }

    public function testFix(): void
    {
        $kind = FreeApplicative::pure(42);
        $fa = FreeApplicative::fix($kind);
        $this->assertInstanceOf(FreeApplicative::class, $fa);
    }

    // --- foldMap ---

    public function testFoldMapPure(): void
    {
        $fa = FreeApplicative::pure(42);
        $result = $fa->foldMap($this->idM, fn(Kind $k) => $k);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapLift(): void
    {
        $fa = FreeApplicative::lift(Id::of(42));
        $result = $fa->foldMap($this->idM, fn(Kind $k) => $k);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapAp(): void
    {
        $ff = FreeApplicative::pure(fn(int $x) => $x * 2);
        $fx = FreeApplicative::lift(Id::of(21));
        $applied = $ff->ap($fx);

        $result = $applied->foldMap($this->idM, fn(Kind $k) => $k);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapWithNaturalTransformation(): void
    {
        $optM = new OptionInstances();
        $nt = fn(Kind $idA) => Option::some(Id::fix($idA)->value);

        $fa = FreeApplicative::lift(Id::of(21))
            ->map(fn(int $x) => $x * 2);

        $result = $fa->foldMap($optM, $nt);
        $this->assertSame(42, Option::fix($result)->match(
            some: fn($v) => $v,
            none: fn() => null,
        ));
    }

    // --- map ---

    public function testMap(): void
    {
        $fa = FreeApplicative::pure(21)->map(fn(int $x) => $x * 2);
        $this->assertSame(42, $this->runFA($fa));
    }

    public function testMapOverLift(): void
    {
        $fa = FreeApplicative::lift(Id::of(21))->map(fn(int $x) => $x * 2);
        $this->assertSame(42, $this->runFA($fa));
    }

    // --- ap ---

    public function testApPurePure(): void
    {
        $ff = FreeApplicative::pure(fn(int $x) => $x + 10);
        $fa = FreeApplicative::pure(32);
        $this->assertSame(42, $this->runFA($ff->ap($fa)));
    }

    public function testApLiftLift(): void
    {
        $ff = FreeApplicative::lift(Id::of(fn(int $x) => $x * 2));
        $fa = FreeApplicative::lift(Id::of(21));
        $this->assertSame(42, $this->runFA($ff->ap($fa)));
    }

    public function testMap2(): void
    {
        $fa = FreeApplicative::lift(Id::of(10));
        $fb = FreeApplicative::lift(Id::of(32));
        $result = $fa->map2($fb, fn(int $a, int $b) => $a + $b);
        $this->assertSame(42, $this->runFA($result));
    }

    // --- Instances (Applicative) ---

    public function testInstancesPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertSame(42, $this->runFA(FreeApplicative::fix($result)));
    }

    public function testInstancesMap(): void
    {
        $fa = FreeApplicative::pure(21);
        $result = $this->inst->map($fa, fn(int $x) => $x * 2);
        $this->assertSame(42, $this->runFA(FreeApplicative::fix($result)));
    }

    public function testInstancesAp(): void
    {
        $ff = FreeApplicative::pure(fn(int $x) => $x * 2);
        $fa = FreeApplicative::lift(Id::of(21));
        $result = $this->inst->ap($ff, $fa);
        $this->assertSame(42, $this->runFA(FreeApplicative::fix($result)));
    }

    public function testInstancesMap2(): void
    {
        $fa = FreeApplicative::pure(10);
        $fb = FreeApplicative::pure(32);
        $result = $this->inst->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        $this->assertSame(42, $this->runFA(FreeApplicative::fix($result)));
    }

    // --- Applicative laws ---

    public function testApplicativeIdentity(): void
    {
        // ap(pure(id), v) === v
        $v = FreeApplicative::lift(Id::of(42));
        $result = $this->inst->ap($this->inst->pure(fn($x) => $x), $v);
        $this->assertSame(42, $this->runFA(FreeApplicative::fix($result)));
    }

    public function testApplicativeHomomorphism(): void
    {
        // ap(pure(f), pure(x)) === pure(f(x))
        $f = fn(int $x) => $x * 2;
        $left = $this->inst->ap($this->inst->pure($f), $this->inst->pure(21));
        $right = $this->inst->pure($f(21));
        $this->assertSame(
            $this->runFA(FreeApplicative::fix($left)),
            $this->runFA(FreeApplicative::fix($right)),
        );
    }

    // --- compile ---

    public function testCompilePure(): void
    {
        $fa = FreeApplicative::pure(42);
        $compiled = $fa->compile(fn(Kind $k) => Option::some(Id::fix($k)->value));
        $this->assertTrue($compiled->isPure());
        $this->assertSame(42, $this->runFA($compiled));
    }

    public function testCompileLift(): void
    {
        $optM = new OptionInstances();
        $nt = fn(Kind $k) => Option::some(Id::fix($k)->value);

        $fa = FreeApplicative::lift(Id::of(42));
        $compiled = $fa->compile($nt);

        $result = $compiled->foldMap($optM, fn(Kind $k) => $k);
        $this->assertSame(42, Option::fix($result)->match(
            some: fn($v) => $v,
            none: fn() => null,
        ));
    }

    // --- analyze ---

    public function testAnalyzePure(): void
    {
        $monoid = new IntSumMonoid();
        $fa = FreeApplicative::pure(42);
        // Pure contributes nothing to analysis
        $result = $fa->analyze($monoid, fn(Kind $k) => 1);
        $this->assertSame(0, $result);
    }

    public function testAnalyzeLift(): void
    {
        $monoid = new IntSumMonoid();
        $fa = FreeApplicative::lift(Id::of(42));
        // One Lift contributes 1
        $result = $fa->analyze($monoid, fn(Kind $k) => 1);
        $this->assertSame(1, $result);
    }

    public function testAnalyzeCountsEffects(): void
    {
        $monoid = new IntSumMonoid();

        // Build: lift(a).map2(lift(b), f) which has 2 effects
        $fa = FreeApplicative::lift(Id::of(10));
        $fb = FreeApplicative::lift(Id::of(20));
        $combined = $fa->map2($fb, fn(int $a, int $b) => $a + $b);

        $count = $combined->analyze($monoid, fn(Kind $k) => 1);
        $this->assertSame(2, $count);
    }

    public function testAnalyzeCollectsEffects(): void
    {
        $monoid = new ArrayMonoid();

        $fa = FreeApplicative::lift(Id::of('read'));
        $fb = FreeApplicative::lift(Id::of('write'));
        $combined = $fa->map2($fb, fn(string $a, string $b) => "$a+$b");

        $effects = $combined->analyze($monoid, fn(Kind $k) => [Id::fix($k)->value]);
        $this->assertSame(['read', 'write'], $effects);
    }

    // --- Chained operations ---

    public function testMultipleMapAndAp(): void
    {
        $fa = FreeApplicative::lift(Id::of(5))
            ->map(fn(int $x) => $x + 5)
            ->map(fn(int $x) => $x * 2);

        $this->assertSame(20, $this->runFA($fa));
    }

    public function testThreeWayMap2(): void
    {
        $a = FreeApplicative::lift(Id::of(10));
        $b = FreeApplicative::lift(Id::of(20));
        $c = FreeApplicative::lift(Id::of(12));

        $result = $a->map2($b, fn(int $x, int $y) => $x + $y)
            ->map2($c, fn(int $sum, int $z) => $sum + $z);

        $this->assertSame(42, $this->runFA($result));
    }
}
