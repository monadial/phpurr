<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

use Phpurr\CatsEffect\Runtime\FiberRuntime;
use Phpurr\CatsEffect\Runtime\IORuntime;
use Phpurr\CatsEffect\Std\Deferred;

/**
 * Structured entry point for IO programs.
 *
 * Subclass and implement `run()` to define your program.
 * The `$shutdown` Deferred completes when SIGINT/SIGTERM is received,
 * enabling graceful shutdown via `IO::race($mainLoop, $shutdown->get())`.
 */
abstract class IOApp
{
    /**
     * Define the program to run.
     *
     * @param list<string> $args Command-line arguments
     * @param Deferred<null> $shutdown Completes on SIGINT/SIGTERM
     * @return IO<int> Exit code
     */
    abstract protected function run(array $args, Deferred $shutdown): IO;

    /**
     * Override to provide a different runtime (e.g. SwooleRuntime).
     */
    protected function runtime(): IORuntime
    {
        return new FiberRuntime();
    }

    /**
     * Entry point that calls exit() with the program's exit code.
     *
     * @param list<string> $args Command-line arguments (typically $argv)
     * @return never
     */
    public function main(array $args): never
    {
        exit($this->unsafeRunMain($args));
    }

    /**
     * Testable variant — runs the program and returns the exit code.
     *
     * @param list<string> $args Command-line arguments
     * @return int Exit code (0 = success, 1 = error)
     */
    public function unsafeRunMain(array $args): int
    {
        $runtime = $this->runtime();

        $program = Deferred::create()->flatMap(function (Deferred $shutdown) use ($args) {
            $this->installSignalHandlers($shutdown);

            return $this->run($args, $shutdown)
                ->handleErrorWith(function (\Throwable $e) {
                    return IO::delay(function () use ($e) {
                        fwrite(STDERR, $e->getMessage() . "\n");
                        return 1;
                    });
                });
        });

        try {
            return $runtime->unsafeRunSync($program);
        } catch (\Throwable $e) {
            fwrite(STDERR, $e->getMessage() . "\n");
            return 1;
        }
    }

    /**
     * Install SIGINT/SIGTERM handlers that complete the shutdown Deferred.
     */
    protected function installSignalHandlers(Deferred $shutdown): void
    {
        if (!function_exists('pcntl_async_signals')) {
            fwrite(STDERR, "pcntl_async_signals() not available, SIGINT/SIGTERM handling disabled\n");
            return;
        }

        pcntl_async_signals(true);

        $handler = function () use ($shutdown): void {
            // Complete the Deferred from signal context.
            // Since we're outside a Fiber, we complete it directly.
            $shutdown->complete(null)->unsafeRunSync();
        };

        pcntl_signal(SIGINT, $handler);
        pcntl_signal(SIGTERM, $handler);
    }
}
