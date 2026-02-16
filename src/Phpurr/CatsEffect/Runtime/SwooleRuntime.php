<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Runtime;

use Phpurr\Cats\Data\Either;
use Phpurr\CatsEffect\CanceledException;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;
use Phpurr\CatsEffect\Outcome;
use Swoole\Coroutine;
use Swoole\Coroutine\Channel;

/**
 * IO runtime backed by Swoole coroutines and event loop.
 *
 * Uses Swoole's cooperative coroutine scheduler instead of PHP Fibers,
 * providing access to Swoole's async I/O primitives (timers, TCP, HTTP, etc).
 */
final class SwooleRuntime implements IORuntime
{
    public function unsafeRunSync(IO $io): mixed
    {
        $result = null;
        $error = null;
        $canceled = false;

        Coroutine\run(function () use ($io, &$result, &$error, &$canceled) {
            try {
                $result = $this->interpret($io);
            } catch (CanceledException) {
                $canceled = true;
            } catch (\Throwable $e) {
                $error = $e;
            }
        });

        if ($canceled) {
            throw new \RuntimeException('IO was canceled');
        }
        if ($error !== null) {
            throw $error;
        }
        return $result;
    }

    public function unsafeRunFiber(IO $io): IOFiber
    {
        // Create a dummy Fiber to satisfy IOFiber's constructor.
        $fiber = new \Fiber(function () {});
        $ioFiber = new IOFiber($fiber);
        $runtime = $this;

        // Spawn a Swoole coroutine to run the IO
        Coroutine::create(function () use ($io, $runtime, $ioFiber) {
            try {
                $result = $runtime->interpret($io);
                $ioFiber->complete(Outcome::succeeded(IO::pure($result)));
            } catch (CanceledException) {
                $ioFiber->complete(Outcome::canceled());
            } catch (\Throwable $e) {
                $ioFiber->complete(Outcome::errored($e));
            }
        });

        return $ioFiber;
    }

    /**
     * Interpret an IO within a Swoole coroutine context.
     * @internal
     */
    public function interpret(IO $io): mixed
    {
        return $io->unsafeRunSyncWith(
            onCede: function () {
                // Yield to Swoole's coroutine scheduler using a minimal sleep.
                // This allows other coroutines to make progress.
                // We use sleep(0.001) instead of sleep(0) because sleep(0)
                // can interfere with PHPUnit's stack introspection.
                if (Coroutine::getCid() > 0) {
                    Coroutine::sleep(0.001);
                }
            },
            onStart: function (IO $child): IOFiber {
                return $this->unsafeRunFiber($child);
            },
            onNever: function () {
                while (true) {
                    Coroutine::sleep(3600);
                }
            },
            onSleep: function (float $seconds) {
                Coroutine::sleep(max(0.001, $seconds));
            },
            onAsync: function (callable $register): Either {
                $result = null;

                $cb = function (Either $either) use (&$result) {
                    $result = $either;
                };

                $register($cb);

                if ($result !== null) {
                    return $result;
                }

                while ($result === null) {
                    Coroutine::sleep(0.001);
                }
                return $result;
            },
        );
    }

    public function shutdown(): void
    {
        // No-op — Swoole cleans up when coroutine context exits
    }
}
