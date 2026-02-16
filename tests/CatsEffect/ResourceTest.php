<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Resource;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class ResourceTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    public function testMakeAcquiresAndReleases(): void
    {
        $log = new \ArrayObject();

        $resource = Resource::make(
            IO::delay(function () use ($log) {
                $log[] = 'acquire';
                return 'handle';
            }),
            function ($handle) use ($log) {
                return IO::delay(function () use ($handle, $log) {
                    $log[] = "release:$handle";
                });
            }
        );

        $io = $resource->use(function ($handle) use ($log) {
            return IO::delay(function () use ($handle, $log) {
                $log[] = "use:$handle";
                return 'result';
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame('result', $result);
        $this->assertSame(['acquire', 'use:handle', 'release:handle'], $log->getArrayCopy());
    }

    public function testReleaseRunsOnError(): void
    {
        $log = new \ArrayObject();

        $resource = Resource::make(
            IO::delay(function () use ($log) {
                $log[] = 'acquire';
                return 'h';
            }),
            function ($h) use ($log) {
                return IO::delay(function () use ($log) {
                    $log[] = 'release';
                });
            }
        );

        $io = $resource->use(function ($h) {
            return IO::raiseError(new \RuntimeException('boom'));
        });

        try {
            $this->runtime->unsafeRunSync($io);
            $this->fail('Expected exception');
        } catch (\RuntimeException $e) {
            $this->assertSame('boom', $e->getMessage());
        }

        $this->assertSame(['acquire', 'release'], $log->getArrayCopy());
    }

    public function testMapTransformsValue(): void
    {
        $resource = Resource::make(
            IO::pure(10),
            fn($x) => IO::unit()
        )->map(fn($x) => $x * 2);

        $io = $resource->use(fn($x) => IO::pure($x));
        $this->assertSame(20, $this->runtime->unsafeRunSync($io));
    }

    public function testFlatMapComposesResources(): void
    {
        $log = new \ArrayObject();

        $outer = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire:outer'; return 'O'; }),
            function ($h) use ($log) {
                return IO::delay(function () use ($log) { $log[] = 'release:outer'; });
            }
        );

        $composed = $outer->flatMap(function ($o) use ($log) {
            return Resource::make(
                IO::delay(function () use ($o, $log) { $log[] = 'acquire:inner'; return 'I'; }),
                function ($h) use ($log) {
                    return IO::delay(function () use ($log) { $log[] = 'release:inner'; });
                }
            );
        });

        $io = $composed->use(function ($inner) use ($log) {
            return IO::delay(function () use ($inner, $log) {
                $log[] = "use:$inner";
                return 'done';
            });
        });

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame('done', $result);
        // Inner released before outer
        $this->assertSame(
            ['acquire:outer', 'acquire:inner', 'use:I', 'release:inner', 'release:outer'],
            $log->getArrayCopy()
        );
    }

    public function testEvalLiftsIO(): void
    {
        $io = Resource::eval(IO::pure(42))->use(fn($x) => IO::pure($x));
        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    public function testPureLiftsValue(): void
    {
        $io = Resource::pure('hello')->use(fn($x) => IO::pure($x));
        $this->assertSame('hello', $this->runtime->unsafeRunSync($io));
    }

    public function testSurroundRunsIOWithinResource(): void
    {
        $log = new \ArrayObject();

        $resource = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire'; return 'h'; }),
            function ($h) use ($log) {
                return IO::delay(function () use ($log) { $log[] = 'release'; });
            }
        );

        $io = $resource->surround(IO::delay(function () use ($log) {
            $log[] = 'body';
            return 99;
        }));

        $result = $this->runtime->unsafeRunSync($io);
        $this->assertSame(99, $result);
        $this->assertSame(['acquire', 'body', 'release'], $log->getArrayCopy());
    }

    public function testAllocatedReturnsValueAndFinalizer(): void
    {
        $log = new \ArrayObject();

        $resource = Resource::make(
            IO::delay(function () use ($log) { $log[] = 'acquire'; return 'val'; }),
            function ($h) use ($log) {
                return IO::delay(function () use ($log) { $log[] = 'release'; });
            }
        );

        $io = $resource->allocated()->flatMap(function ($pair) use ($log) {
            [$value, $finalizer] = $pair;
            $log[] = "got:$value";
            return $finalizer;
        });

        $this->runtime->unsafeRunSync($io);
        $this->assertSame(['acquire', 'got:val', 'release'], $log->getArrayCopy());
    }

    public function testOnFinalizeAddsCleanup(): void
    {
        $log = new \ArrayObject();

        $resource = Resource::make(
            IO::pure('h'),
            function ($h) use ($log) {
                return IO::delay(function () use ($log) { $log[] = 'release'; });
            }
        )->onFinalize(IO::delay(function () use ($log) {
            $log[] = 'finalize';
        }));

        $io = $resource->use(fn($h) => IO::pure('done'));
        $this->runtime->unsafeRunSync($io);
        // onFinalize runs after the main release
        $this->assertContains('finalize', $log->getArrayCopy());
        $this->assertContains('release', $log->getArrayCopy());
    }
}
