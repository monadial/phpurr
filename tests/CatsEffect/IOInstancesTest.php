<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Left;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Instances\IOInstances;

final class IOInstancesTest extends TestCase
{
    private IOInstances $inst;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
    }

    // --- Functor ---

    public function testMap(): void
    {
        $io = IO::pure(21);
        $result = IO::fix($this->inst->map($io, fn(int $x) => $x * 2));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    public function testMapIdentityLaw(): void
    {
        $io = IO::pure(42);
        $result = IO::fix($this->inst->map($io, fn($x) => $x));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    // --- Applicative ---

    public function testPure(): void
    {
        $result = IO::fix($this->inst->pure(42));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    public function testAp(): void
    {
        $ff = IO::pure(fn(int $x) => $x * 2);
        $fa = IO::pure(21);
        $result = IO::fix($this->inst->ap($ff, $fa));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    public function testMap2(): void
    {
        $fa = IO::pure(20);
        $fb = IO::pure(22);
        $result = IO::fix($this->inst->map2($fa, $fb, fn(int $a, int $b) => $a + $b));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $io = IO::pure(21);
        $result = IO::fix($this->inst->flatMap($io, fn(int $x) => IO::pure($x * 2)));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    public function testFlatten(): void
    {
        $io = IO::pure(IO::pure(42));
        $result = IO::fix($this->inst->flatten($io));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    public function testTailRecM(): void
    {
        $result = IO::fix($this->inst->tailRecM(0, fn(int $n) =>
            $n >= 100
                ? IO::pure(['right', $n])
                : IO::pure(['left', $n + 1])
        ));
        $this->assertSame(100, $result->unsafeRunSync());
    }

    public function testTailRecMStackSafe(): void
    {
        $result = IO::fix($this->inst->tailRecM(0, fn(int $n) =>
            $n >= 10000
                ? IO::pure(['right', $n])
                : IO::pure(['left', $n + 1])
        ));
        $this->assertSame(10000, $result->unsafeRunSync());
    }

    // --- MonadError ---

    public function testRaiseError(): void
    {
        $io = IO::fix($this->inst->raiseError(new \RuntimeException('test')));
        $this->expectException(\RuntimeException::class);
        $io->unsafeRunSync();
    }

    public function testHandleErrorWith(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'));
        $result = IO::fix($this->inst->handleErrorWith($io, fn($e) => IO::pure('recovered')));
        $this->assertSame('recovered', $result->unsafeRunSync());
    }

    public function testAttemptSuccess(): void
    {
        $io = IO::pure(42);
        $result = IO::fix($this->inst->attempt($io))->unsafeRunSync();
        $this->assertInstanceOf(Right::class, $result);
        $this->assertSame(42, $result->value);
    }

    public function testAttemptError(): void
    {
        $io = IO::raiseError(new \RuntimeException('boom'));
        $result = IO::fix($this->inst->attempt($io))->unsafeRunSync();
        $this->assertInstanceOf(Left::class, $result);
    }

    public function testEnsurePass(): void
    {
        $io = IO::pure(42);
        $result = IO::fix($this->inst->ensure($io, new \RuntimeException('nope'), fn($x) => $x > 0));
        $this->assertSame(42, $result->unsafeRunSync());
    }

    public function testEnsureFail(): void
    {
        $io = IO::pure(-1);
        $result = IO::fix($this->inst->ensure($io, new \RuntimeException('nope'), fn($x) => $x > 0));
        $this->expectException(\RuntimeException::class);
        $result->unsafeRunSync();
    }

    // --- Monad laws ---

    public function testLeftIdentity(): void
    {
        $a = 42;
        $f = fn(int $x) => IO::pure($x * 2);
        $lhs = IO::fix($this->inst->flatMap($this->inst->pure($a), $f))->unsafeRunSync();
        $rhs = IO::fix($f($a))->unsafeRunSync();
        $this->assertSame($lhs, $rhs);
    }

    public function testRightIdentity(): void
    {
        $fa = IO::pure(42);
        $lhs = IO::fix($this->inst->flatMap($fa, fn($a) => $this->inst->pure($a)))->unsafeRunSync();
        $rhs = IO::fix($fa)->unsafeRunSync();
        $this->assertSame($lhs, $rhs);
    }

    public function testAssociativity(): void
    {
        $fa = IO::pure(1);
        $f = fn(int $x) => IO::pure($x + 1);
        $g = fn(int $x) => IO::pure($x * 2);
        $lhs = IO::fix($this->inst->flatMap($this->inst->flatMap($fa, $f), $g))->unsafeRunSync();
        $rhs = IO::fix($this->inst->flatMap($fa, fn($a) => $this->inst->flatMap($f($a), $g)))->unsafeRunSync();
        $this->assertSame($lhs, $rhs);
    }
}
