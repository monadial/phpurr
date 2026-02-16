<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOKind;

final class IOTest extends TestCase
{
    // --- Pure ---

    public function testPure(): void
    {
        $io = IO::pure(42);
        $this->assertSame(42, $io->unsafeRunSync());
    }

    public function testPureString(): void
    {
        $this->assertSame('hello', IO::pure('hello')->unsafeRunSync());
    }

    public function testPureNull(): void
    {
        $this->assertNull(IO::pure(null)->unsafeRunSync());
    }

    // --- Error ---

    public function testRaiseError(): void
    {
        $io = IO::raiseError(new \RuntimeException('boom'));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('boom');
        $io->unsafeRunSync();
    }

    // --- Kind / Brand ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, IO::pure(42));
    }

    public function testBrand(): void
    {
        $this->assertSame(IOKind::class, IO::brand());
    }

    public function testFix(): void
    {
        $io = IO::pure(42);
        $fixed = IO::fix($io);
        $this->assertSame(42, $fixed->unsafeRunSync());
    }

    // --- Delay ---

    public function testDelay(): void
    {
        $called = false;
        $io = IO::delay(function () use (&$called) {
            $called = true;
            return 42;
        });
        $this->assertFalse($called, 'Delay should be lazy');
        $this->assertSame(42, $io->unsafeRunSync());
        $this->assertTrue($called);
    }

    public function testDelayThrows(): void
    {
        $io = IO::delay(fn() => throw new \RuntimeException('oops'));
        $this->expectException(\RuntimeException::class);
        $io->unsafeRunSync();
    }

    // --- Map ---

    public function testMap(): void
    {
        $io = IO::pure(21)->map(fn(int $x) => $x * 2);
        $this->assertSame(42, $io->unsafeRunSync());
    }

    public function testMapChained(): void
    {
        $io = IO::pure(10)
            ->map(fn(int $x) => $x + 5)
            ->map(fn(int $x) => $x * 2);
        $this->assertSame(30, $io->unsafeRunSync());
    }

    public function testMapOverError(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'))
            ->map(fn($x) => $x * 2);
        $this->expectException(\RuntimeException::class);
        $io->unsafeRunSync();
    }

    // --- FlatMap ---

    public function testFlatMap(): void
    {
        $io = IO::pure(21)->flatMap(fn(int $x) => IO::pure($x * 2));
        $this->assertSame(42, $io->unsafeRunSync());
    }

    public function testFlatMapChained(): void
    {
        $io = IO::pure(1)
            ->flatMap(fn(int $x) => IO::pure($x + 1))
            ->flatMap(fn(int $x) => IO::pure($x + 1))
            ->flatMap(fn(int $x) => IO::pure($x + 1));
        $this->assertSame(4, $io->unsafeRunSync());
    }

    public function testFlatMapWithError(): void
    {
        $io = IO::pure(42)->flatMap(fn($x) => IO::raiseError(new \RuntimeException('nope')));
        $this->expectException(\RuntimeException::class);
        $io->unsafeRunSync();
    }

    public function testFlatMapShortCircuitsOnError(): void
    {
        $called = false;
        $io = IO::raiseError(new \RuntimeException('first'))
            ->flatMap(function ($x) use (&$called) {
                $called = true;
                return IO::pure($x);
            });
        try {
            $io->unsafeRunSync();
        } catch (\RuntimeException) {
        }
        $this->assertFalse($called);
    }

    // --- Stack safety ---

    public function testDeepFlatMapChain(): void
    {
        $io = IO::pure(0);
        for ($i = 0; $i < 10000; $i++) {
            $io = $io->flatMap(fn(int $x) => IO::pure($x + 1));
        }
        $this->assertSame(10000, $io->unsafeRunSync());
    }

    public function testDeepMapChain(): void
    {
        $io = IO::pure(0);
        for ($i = 0; $i < 10000; $i++) {
            $io = $io->map(fn(int $x) => $x + 1);
        }
        $this->assertSame(10000, $io->unsafeRunSync());
    }

    // --- Attempt ---

    public function testAttemptSuccess(): void
    {
        $io = IO::pure(42)->attempt();
        $result = $io->unsafeRunSync();
        $this->assertInstanceOf(\Phpurr\Cats\Data\Right::class, $result);
        $this->assertSame(42, $result->value);
    }

    public function testAttemptError(): void
    {
        $io = IO::raiseError(new \RuntimeException('boom'))->attempt();
        $result = $io->unsafeRunSync();
        $this->assertInstanceOf(\Phpurr\Cats\Data\Left::class, $result);
        $this->assertInstanceOf(\RuntimeException::class, $result->value);
    }

    public function testAttemptDelayError(): void
    {
        $io = IO::delay(fn() => throw new \RuntimeException('oops'))->attempt();
        $result = $io->unsafeRunSync();
        $this->assertInstanceOf(\Phpurr\Cats\Data\Left::class, $result);
    }

    // --- HandleErrorWith ---

    public function testHandleErrorWith(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'))
            ->handleErrorWith(fn(\Throwable $e) => IO::pure('recovered: ' . $e->getMessage()));
        $this->assertSame('recovered: fail', $io->unsafeRunSync());
    }

    public function testHandleErrorWithNoError(): void
    {
        $io = IO::pure(42)
            ->handleErrorWith(fn(\Throwable $e) => IO::pure(-1));
        $this->assertSame(42, $io->unsafeRunSync());
    }

    public function testHandleErrorWithReraisesDifferentError(): void
    {
        $io = IO::raiseError(new \RuntimeException('first'))
            ->handleErrorWith(fn($e) => IO::raiseError(new \LogicException('second')));
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('second');
        $io->unsafeRunSync();
    }

    public function testAttemptThenFlatMap(): void
    {
        $io = IO::raiseError(new \RuntimeException('fail'))
            ->attempt()
            ->flatMap(fn($either) => IO::pure($either->match(
                fn($e) => 'error: ' . $e->getMessage(),
                fn($a) => 'ok: ' . $a,
            )));
        $this->assertSame('error: fail', $io->unsafeRunSync());
    }

    // --- Convenience: unit ---

    public function testVoidUnit(): void
    {
        $io = IO::unit();
        $this->assertNull($io->unsafeRunSync());
    }
}
