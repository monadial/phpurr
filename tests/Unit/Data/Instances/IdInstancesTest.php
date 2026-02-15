<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Instances\IdInstances;

final class IdInstancesTest extends TestCase
{
    private IdInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new IdInstances();
    }

    // --- Functor ---

    public function testMap(): void
    {
        $result = $this->inst->map(Id::of(21), fn(int $x) => $x * 2);
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = $this->inst->pure(42);
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- Apply ---

    public function testAp(): void
    {
        $ff = Id::of(fn(int $x) => $x * 2);
        $fa = Id::of(21);
        $result = $this->inst->ap($ff, $fa);
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testMap2(): void
    {
        $result = $this->inst->map2(
            Id::of(10),
            Id::of(32),
            fn(int $a, int $b) => $a + $b,
        );
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $result = $this->inst->flatMap(
            Id::of(21),
            fn(int $x) => Id::of($x * 2),
        );
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testFlatten(): void
    {
        $result = $this->inst->flatten(Id::of(Id::of(42)));
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- Comonad ---

    public function testExtract(): void
    {
        $result = $this->inst->extract(Id::of(42));
        $this->assertSame(42, $result);
    }

    // --- CoflatMap ---

    public function testCoflatMap(): void
    {
        $result = $this->inst->coflatMap(
            Id::of(21),
            fn(Kind $fa) => Id::fix($fa)->value * 2,
        );
        $this->assertSame(42, Id::fix($result)->value);
    }

    public function testCoflatten(): void
    {
        $id = Id::of(42);
        $result = $this->inst->coflatten($id);
        $inner = Id::fix($result)->value;
        $this->assertInstanceOf(Id::class, Id::fix($inner));
        $this->assertSame(42, Id::fix($inner)->value);
    }

    // --- Foldable ---

    public function testFoldLeft(): void
    {
        $result = $this->inst->foldLeft(Id::of(10), 5, fn(int $b, int $a) => $b + $a);
        $this->assertSame(15, $result);
    }

    public function testFoldRight(): void
    {
        $result = $this->inst->foldRight(Id::of(10), 5, fn(int $a, mixed $lb) => $a + $lb);
        $this->assertSame(15, $result);
    }

    // --- Monad laws (basic verification) ---

    public function testLeftIdentity(): void
    {
        $f = fn(int $x) => Id::of($x * 2);
        $result1 = $this->inst->flatMap($this->inst->pure(21), $f);
        $result2 = $f(21);
        $this->assertSame(Id::fix($result2)->value, Id::fix($result1)->value);
    }

    public function testRightIdentity(): void
    {
        $fa = Id::of(42);
        $result = $this->inst->flatMap($fa, fn(mixed $a) => $this->inst->pure($a));
        $this->assertSame(42, Id::fix($result)->value);
    }

    // --- Comonad laws (basic verification) ---

    public function testExtractCoflatMap(): void
    {
        $fa = Id::of(42);
        $result = $this->inst->coflatMap($fa, fn(Kind $w) => $this->inst->extract($w));
        $this->assertSame(42, Id::fix($result)->value);
    }
}
