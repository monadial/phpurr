<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Runtime;

use Phpurr\Cats\Data\Either;
use Phpurr\CatsEffect\CanceledException;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;
use Phpurr\CatsEffect\Outcome;

/**
 * Default IO runtime using PHP Fibers with cooperative scheduling.
 */
final class FiberRuntime implements IORuntime
{
    private FiberScheduler $scheduler;

    public function __construct(?FiberScheduler $scheduler = null)
    {
        $this->scheduler = $scheduler ?? new FiberScheduler();
    }

    public function getScheduler(): FiberScheduler
    {
        return $this->scheduler;
    }

    public function unsafeRunSync(IO $io): mixed
    {
        $ioFiber = $this->unsafeRunFiber($io);

        // Run the scheduler until the root fiber completes (not all fibers)
        while ($ioFiber->getOutcome() === null) {
            if (!$this->scheduler->tick()) {
                // No work done — check for sleeping fibers
                if (!$this->scheduler->isEmpty()) {
                    usleep(1000);
                } else {
                    break;
                }
            }
        }

        $outcome = $ioFiber->getOutcome();
        if ($outcome === null) {
            throw new \RuntimeException('IO fiber did not complete');
        }

        return $outcome->match(
            fn(IO $resultIo) => $resultIo->unsafeRunSync(),
            fn(\Throwable $e) => throw $e,
            fn() => throw new \RuntimeException('IO was canceled'),
        );
    }

    public function unsafeRunFiber(IO $io): IOFiber
    {
        $runtime = $this;
        $ioFiber = null;

        $fiber = $this->scheduler->enqueue(function () use ($io, &$ioFiber, $runtime) {
            try {
                $result = $runtime->interpret($io);
                $ioFiber->complete(Outcome::succeeded(IO::pure($result)));
            } catch (CanceledException) {
                $ioFiber->complete(Outcome::canceled());
            } catch (\Throwable $e) {
                $ioFiber->complete(Outcome::errored($e));
            }
        });

        $ioFiber = new IOFiber($fiber);
        
        return $ioFiber;
    }

    /**
     * Fiber-aware IO interpreter. Must be called from within a Fiber
     * managed by this runtime's scheduler.
     * @internal
     */
    public function interpret(IO $io): mixed
    {
        return $io->unsafeRunSyncWith(
            onCede: function () {
                \Fiber::suspend();
            },
            onStart: function (IO $child): IOFiber {
                return $this->unsafeRunFiber($child);
            },
            onNever: function () {
                while (true) {
                    \Fiber::suspend();
                }
            },
            onSleep: function (float $seconds) {
                $this->scheduler->sleepCurrentFor($seconds);
            },
            onAsync: function (callable $register): Either {
                $result = null;
                $completed = false;
                $currentFiber = \Fiber::getCurrent();

                $cb = function (Either $either) use (&$result, &$completed, $currentFiber) {
                    $result = $either;
                    $completed = true;
                    // If the fiber is suspended, re-enqueue it
                    if ($currentFiber !== null && $currentFiber->isSuspended()) {
                        $this->scheduler->enqueueFiber($currentFiber);
                    }
                };

                $finalizer = $register($cb);

                if ($completed) {
                    // Callback fired synchronously
                    return $result;
                }

                // Callback hasn't fired yet — park until it does
                \Fiber::suspend('sleep');
                return $result;
            },
        );
    }

    public function shutdown(): void
    {
        // No-op for fiber runtime
    }
}
