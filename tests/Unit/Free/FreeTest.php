<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Free;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\IdKind;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\OptionInstances;
use Phpurr\Cats\Free\Free;
use Phpurr\Cats\Free\FreeKind;

final class FreeTest extends TestCase
{
    private IdInstances $idM;

    protected function setUp(): void
    {
        $this->idM = new IdInstances();
    }

    // --- Constructors ---

    public function testPureCreation(): void
    {
        $free = Free::pure(42);
        $this->assertTrue($free->isPure());
        $this->assertFalse($free->isSuspend());
        $this->assertFalse($free->isFlatMapped());
    }

    public function testSuspendCreation(): void
    {
        $free = Free::suspend(Id::of(42));
        $this->assertTrue($free->isSuspend());
        $this->assertFalse($free->isPure());
        $this->assertFalse($free->isFlatMapped());
    }

    public function testLiftF(): void
    {
        $free = Free::liftF($this->idM, Id::of(42));
        $this->assertTrue($free->isSuspend());
    }

    // --- Observers ---

    public function testExtractFromPure(): void
    {
        $free = Free::pure(42);
        $this->assertSame(42, $free->extract());
    }

    public function testExtractFromNonPureThrows(): void
    {
        $free = Free::suspend(Id::of(42));
        $this->expectException(\LogicException::class);
        $free->extract();
    }

    public function testGetSuspendFromSuspend(): void
    {
        $id = Id::of(42);
        $free = Free::suspend($id);
        $this->assertSame($id, $free->getSuspend());
    }

    public function testGetSuspendFromNonSuspendThrows(): void
    {
        $free = Free::pure(42);
        $this->expectException(\LogicException::class);
        $free->getSuspend();
    }

    // --- Core operations ---

    public function testMapBuildsFlatMapped(): void
    {
        $free = Free::pure(21)->map($this->idM, fn(int $x) => $x * 2);
        $this->assertTrue($free->isFlatMapped());
    }

    public function testFlatMapBuildsFlatMapped(): void
    {
        $free = Free::pure(21)->flatMap(fn(int $x) => Free::pure($x * 2));
        $this->assertTrue($free->isFlatMapped());
    }

    // --- Fold ---

    public function testFoldPure(): void
    {
        $free = Free::pure(42);
        $result = $free->fold(
            fn(int $a) => "pure:$a",
            fn(Kind $fa) => 'suspend',
        );
        $this->assertSame('pure:42', $result);
    }

    public function testFoldSuspend(): void
    {
        $free = Free::suspend(Id::of(42));
        $result = $free->fold(
            fn(int $a) => 'pure',
            fn(Kind $fa) => 'suspend:' . Id::fix($fa)->value,
        );
        $this->assertSame('suspend:42', $result);
    }

    public function testFoldFlatMappedThrows(): void
    {
        $free = Free::pure(42)->flatMap(fn(int $x) => Free::pure($x));
        $this->expectException(\LogicException::class);
        $free->fold(fn($a) => $a, fn($fa) => $fa);
    }

    // --- foldMap ---

    public function testFoldMapPure(): void
    {
        $free = Free::pure(42);
        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapSuspend(): void
    {
        $free = Free::suspend(Id::of(42));
        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapFlatMapped(): void
    {
        $free = Free::pure(21)->flatMap(fn(int $x) => Free::pure($x * 2));
        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapChainedFlatMaps(): void
    {
        $free = Free::pure(10)
            ->flatMap(fn(int $x) => Free::pure($x + 5))
            ->flatMap(fn(int $x) => Free::pure($x * 2))
            ->flatMap(fn(int $x) => Free::pure($x + 12));

        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFoldMapSuspendThenFlatMap(): void
    {
        $free = Free::suspend(Id::of(10))
            ->flatMap(fn(int $x) => Free::pure($x * 2));

        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(20, Id::fix($result)->value);
    }

    public function testFoldMapWithNaturalTransformation(): void
    {
        // Transform Id ~> Option (wrapping in Some)
        $optM = new OptionInstances();
        $nt = fn(Kind $idA) => Option::some(Id::fix($idA)->value);

        $free = Free::suspend(Id::of(21))
            ->flatMap(fn(int $x) => Free::pure($x * 2));

        $result = $free->foldMap($optM, $nt);
        $opt = Option::fix($result);
        $this->assertSame(42, $opt->match(
            some: fn($v) => $v,
            none: fn() => null,
        ));
    }

    // --- run ---

    public function testRunWithIdMonad(): void
    {
        $free = Free::pure(21)
            ->flatMap(fn(int $x) => Free::suspend(Id::of($x * 2)));

        $result = $free->run($this->idM);
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- Map correctness via foldMap ---

    public function testMapCompositionViaFoldMap(): void
    {
        $free = Free::pure(5)
            ->map($this->idM, fn(int $x) => $x * 2)
            ->map($this->idM, fn(int $x) => $x + 3);

        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(13, Id::fix($result)->value);
    }

    // --- Flatten ---

    public function testFlatten(): void
    {
        $inner = Free::pure(42);
        $outer = Free::pure($inner);
        $flat = $outer->flatten($this->idM);

        $result = $flat->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- Kind / Brand ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, Free::pure(42));
    }

    public function testBrand(): void
    {
        $this->assertSame(FreeKind::class, Free::brand());
    }

    public function testFix(): void
    {
        /** @var Kind $kind */
        $kind = Free::pure(42);
        $free = Free::fix($kind);
        $this->assertInstanceOf(Free::class, $free);
        $this->assertSame(42, $free->extract());
    }

    // --- compile / mapK ---

    public function testCompilePure(): void
    {
        // compile on Pure doesn't transform anything (no suspended effects)
        $free = Free::pure(42);
        $compiled = $free->compile(fn(Kind $fa) => Option::some(Id::fix($fa)->value));

        $this->assertTrue($compiled->isPure());
        $this->assertSame(42, $compiled->extract());
    }

    public function testCompileSuspend(): void
    {
        // compile transforms the suspended effect via natural transformation
        $free = Free::suspend(Id::of(42));
        $compiled = $free->compile(fn(Kind $fa) => Option::some(Id::fix($fa)->value));

        $this->assertTrue($compiled->isSuspend());
        $opt = Option::fix($compiled->getSuspend());
        $this->assertSame(42, $opt->match(some: fn($v) => $v, none: fn() => null));
    }

    public function testCompileFlatMapped(): void
    {
        // compile transforms algebra through flatMap chains
        $optM = new OptionInstances();
        $nt = fn(Kind $fa) => Option::some(Id::fix($fa)->value);

        $free = Free::suspend(Id::of(10))
            ->flatMap(fn(int $x) => Free::suspend(Id::of($x * 2)))
            ->flatMap(fn(int $x) => Free::pure($x + 1));

        $compiled = $free->compile($nt);

        // Interpret the compiled Free<OptionKind, A> using Option monad
        $result = $compiled->foldMap($optM, fn(Kind $fa) => $fa);
        $this->assertSame(21, Option::fix($result)->match(
            some: fn($v) => $v,
            none: fn() => null,
        ));
    }

    public function testCompileIdentity(): void
    {
        // Compiling with identity should be equivalent to the original
        $free = Free::suspend(Id::of(10))
            ->flatMap(fn(int $x) => Free::pure($x + 5));

        $compiled = $free->compile(fn(Kind $fa) => $fa);
        $result = $compiled->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(15, Id::fix($result)->value);
    }

    // --- Stack safety (right-association of FlatMapped) ---

    public function testFoldMapRightAssociatesDeepChain(): void
    {
        // Build a deep chain of flatMaps that would stack-overflow
        // without right-association in foldMap
        $free = Free::pure(0);
        for ($i = 0; $i < 1000; $i++) {
            $free = $free->flatMap(fn(int $x) => Free::pure($x + 1));
        }

        $result = $free->foldMap($this->idM, fn(Kind $fa) => $fa);
        $this->assertSame(1000, Id::fix($result)->value);
    }
}
