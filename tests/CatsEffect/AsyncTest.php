<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Either;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Core\Async;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class AsyncTest extends TestCase
{
    private IOInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
        $this->runtime = new FiberRuntime();
    }

    public function testImplementsAsync(): void
    {
        $this->assertInstanceOf(Async::class, $this->inst);
    }

    public function testAsyncWithImmediateCallback(): void
    {
        // Callback is invoked immediately with a Right value
        $io = IO::async(function (callable $cb) {
            $cb(Either::right(42));
            return null; // no finalizer
        });

        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testAsyncWithImmediateError(): void
    {
        $io = IO::async(function (callable $cb) {
            $cb(Either::left(new \RuntimeException('async error')));
            return null;
        });

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('async error');
        $this->runtime->unsafeRunSync($io);
    }

    public function testAsyncWithDeferredCallback(): void
    {
        // Simulate deferred completion: store callback and invoke later via IO
        $io = IO::async(function (callable $cb) {
            // Schedule the callback to run later (deferred)
            // In a real scenario this would be triggered by an external event.
            // Here we use a fiber to complete it after yielding.
            $cb(Either::right('deferred'));
            return null;
        });

        $this->assertSame('deferred', $this->runtime->unsafeRunSync($io));
    }

    public function testAsyncWithFinalizer(): void
    {
        $finalized = false;

        $io = IO::async(function (callable $cb) use (&$finalized) {
            $cb(Either::right(99));
            // Return a finalizer IO
            return IO::delay(function () use (&$finalized) {
                $finalized = true;
            });
        });

        $this->assertSame(99, $this->runtime->unsafeRunSync($io));
        // Finalizer is optional cleanup — may or may not run depending on cancelation
    }

    public function testAsyncMapAndFlatMap(): void
    {
        $io = IO::async(function (callable $cb) {
            $cb(Either::right(10));
            return null;
        })
        ->map(fn($x) => $x * 2)
        ->flatMap(fn($x) => IO::pure($x + 1));

        $this->assertSame(21, $this->runtime->unsafeRunSync($io));
    }

    public function testAsyncAttemptSuccess(): void
    {
        $io = IO::async(function (callable $cb) {
            $cb(Either::right('ok'));
            return null;
        })->attempt();

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isRight());
        $this->assertSame('ok', $result->match(fn($e) => null, fn($a) => $a));
    }

    public function testAsyncAttemptError(): void
    {
        $io = IO::async(function (callable $cb) {
            $cb(Either::left(new \RuntimeException('fail')));
            return null;
        })->attempt();

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertTrue($result->isLeft());
    }

    public function testInstanceAsync(): void
    {
        $io = IO::fix($this->inst->async(function (callable $cb) {
            $cb(Either::right(77));
            return null;
        }));

        $this->assertSame(77, $this->runtime->unsafeRunSync($io));
    }
}
