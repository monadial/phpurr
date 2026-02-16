<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Runtime;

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
        $this->scheduler->run();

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
        $ioFiber = null;

        $fiber = $this->scheduler->enqueue(function () use ($io, &$ioFiber) {
            try {
                $result = $io->unsafeRunSync();
                $ioFiber->complete(Outcome::succeeded(IO::pure($result)));
            } catch (\Throwable $e) {
                $ioFiber->complete(Outcome::errored($e));
            }
        });

        $ioFiber = new IOFiber($fiber);
        return $ioFiber;
    }

    public function shutdown(): void
    {
        // No-op for fiber runtime
    }
}
