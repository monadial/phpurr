<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data\Instances;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Nested;
use Phpurr\Cats\Data\Id;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Instances\NestedInstances;
use Phpurr\Cats\Data\Instances\IdInstances;
use Phpurr\Cats\Data\Instances\OptionInstances;

final class NestedInstancesTest extends TestCase
{
    private NestedInstances $idOptionInst;
    private IdInstances $idInst;
    private OptionInstances $optInst;

    protected function setUp(): void
    {
        $this->idInst = new IdInstances();
        $this->optInst = new OptionInstances();
        $this->idOptionInst = new NestedInstances($this->idInst, $this->optInst);
    }

    // --- Functor ---

    public function testMapSome(): void
    {
        // Nested<Id, Option, int>: Id(Some(21))
        $nested = Nested::of(Id::of(Option::some(21)));
        $result = $this->idOptionInst->map($nested, fn(int $x) => $x * 2);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    public function testMapNone(): void
    {
        // Nested<Id, Option, int>: Id(None)
        $nested = Nested::of(Id::of(Option::none()));
        $result = $this->idOptionInst->map($nested, fn(int $x) => $x * 2);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertTrue($inner->isEmpty());
    }

    public function testMapWithStringTransformation(): void
    {
        $nested = Nested::of(Id::of(Option::some('hello')));
        $result = $this->idOptionInst->map($nested, fn(string $s) => strtoupper($s));
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame('HELLO', $inner->getOrElse(''));
    }

    // --- Functor law: identity ---

    public function testFunctorIdentity(): void
    {
        $nested = Nested::of(Id::of(Option::some(42)));
        $result = $this->idOptionInst->map($nested, fn(mixed $x) => $x);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    // --- Functor law: composition ---

    public function testFunctorComposition(): void
    {
        $nested = Nested::of(Id::of(Option::some(10)));
        $f = fn(int $x) => $x * 2;
        $g = fn(int $x) => $x + 1;

        $result1 = $this->idOptionInst->map(
            $this->idOptionInst->map($nested, $f),
            $g,
        );
        $result2 = $this->idOptionInst->map($nested, fn(int $x) => $g($f($x)));

        $v1 = Option::fix(Id::fix(Nested::fix($result1)->value())->value)->getOrElse(0);
        $v2 = Option::fix(Id::fix(Nested::fix($result2)->value())->value)->getOrElse(0);
        $this->assertSame($v1, $v2);
        $this->assertSame(21, $v1);
    }

    // --- Invariant ---

    public function testImap(): void
    {
        $nested = Nested::of(Id::of(Option::some(21)));
        $result = $this->idOptionInst->imap(
            $nested,
            fn(int $x) => $x * 2,
            fn(int $x) => intdiv($x, 2),
        );
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = $this->idOptionInst->pure(42);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    public function testPureString(): void
    {
        $result = $this->idOptionInst->pure('hello');
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame('hello', $inner->getOrElse(''));
    }

    // --- Apply ---

    public function testApSomeSome(): void
    {
        $ff = Nested::of(Id::of(Option::some(fn(int $x) => $x * 2)));
        $fa = Nested::of(Id::of(Option::some(21)));
        $result = $this->idOptionInst->ap($ff, $fa);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    public function testApSomeNone(): void
    {
        $ff = Nested::of(Id::of(Option::some(fn(int $x) => $x * 2)));
        $fa = Nested::of(Id::of(Option::none()));
        $result = $this->idOptionInst->ap($ff, $fa);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertTrue($inner->isEmpty());
    }

    public function testApNoneSome(): void
    {
        $ff = Nested::of(Id::of(Option::none()));
        $fa = Nested::of(Id::of(Option::some(21)));
        $result = $this->idOptionInst->ap($ff, $fa);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertTrue($inner->isEmpty());
    }

    public function testApNoneNone(): void
    {
        $ff = Nested::of(Id::of(Option::none()));
        $fa = Nested::of(Id::of(Option::none()));
        $result = $this->idOptionInst->ap($ff, $fa);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertTrue($inner->isEmpty());
    }

    // --- Map2 ---

    public function testMap2SomeSome(): void
    {
        $fa = Nested::of(Id::of(Option::some(10)));
        $fb = Nested::of(Id::of(Option::some(32)));
        $result = $this->idOptionInst->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    public function testMap2SomeNone(): void
    {
        $fa = Nested::of(Id::of(Option::some(10)));
        $fb = Nested::of(Id::of(Option::none()));
        $result = $this->idOptionInst->map2($fa, $fb, fn(int $a, int $b) => $a + $b);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertTrue($inner->isEmpty());
    }

    // --- Applicative law: identity ---

    public function testApplicativeIdentity(): void
    {
        $fa = Nested::of(Id::of(Option::some(42)));
        $pureId = $this->idOptionInst->pure(fn(mixed $x) => $x);
        $result = $this->idOptionInst->ap($pureId, $fa);
        $unwrapped = Nested::fix($result)->value();
        $inner = Option::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->getOrElse(0));
    }

    // --- Applicative law: homomorphism ---

    public function testApplicativeHomomorphism(): void
    {
        $f = fn(int $x) => $x * 2;
        $result1 = $this->idOptionInst->ap($this->idOptionInst->pure($f), $this->idOptionInst->pure(21));
        $result2 = $this->idOptionInst->pure($f(21));

        $v1 = Option::fix(Id::fix(Nested::fix($result1)->value())->value)->getOrElse(0);
        $v2 = Option::fix(Id::fix(Nested::fix($result2)->value())->value)->getOrElse(0);
        $this->assertSame(42, $v1);
        $this->assertSame($v1, $v2);
    }

    // --- Composed with two Ids ---

    public function testIdIdComposition(): void
    {
        $inst = new NestedInstances($this->idInst, $this->idInst);
        $nested = Nested::of(Id::of(Id::of(21)));
        $result = $inst->map($nested, fn(int $x) => $x * 2);
        $unwrapped = Nested::fix($result)->value();
        $inner = Id::fix(Id::fix($unwrapped)->value);
        $this->assertSame(42, $inner->value);
    }
}
