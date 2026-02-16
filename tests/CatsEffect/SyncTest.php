<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Core\Sync;
use Phpurr\CatsEffect\Instances\IOInstances;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class SyncTest extends TestCase
{
    private IOInstances $inst;
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->inst = new IOInstances();
        $this->runtime = new FiberRuntime();
    }

    public function testImplementsSync(): void
    {
        $this->assertInstanceOf(Sync::class, $this->inst);
    }

    public function testBlockingEvaluatesThunk(): void
    {
        $io = IO::blocking(fn() => 42);
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testBlockingIsLazy(): void
    {
        $called = false;
        $io = IO::blocking(function () use (&$called) {
            $called = true;
            return 'result';
        });
        $this->assertFalse($called);
        $this->assertSame('result', $this->runtime->unsafeRunSync($io));
        $this->assertTrue($called);
    }

    public function testBlockingThrows(): void
    {
        $io = IO::blocking(fn() => throw new \RuntimeException('oops'));
        $this->expectException(\RuntimeException::class);
        $this->runtime->unsafeRunSync($io);
    }

    public function testSyncDelay(): void
    {
        $io = IO::fix($this->inst->delay(fn() => 42));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testSyncBlocking(): void
    {
        $io = IO::fix($this->inst->blocking(fn() => 'blocked'));
        $this->assertSame('blocked', $this->runtime->unsafeRunSync($io));
    }
}
