<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Std;

use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;

/**
 * Structured concurrency scope.
 *
 * All fibers spawned via `supervise()` are canceled when the scope exits
 * (whether by success, error, or cancelation).
 */
final class Supervisor
{
    /** @var array<IOFiber> */
    private array $fibers = [];

    private function __construct() {}

    /**
     * Run the body with a Supervisor scope. All supervised fibers are
     * canceled when the body completes.
     *
     * @template A
     * @param callable(Supervisor): IO<A> $body
     * @return IO<A>
     */
    public static function apply(callable $body): IO
    {
        return IO::delay(fn() => new self())->flatMap(function (self $sup) use ($body) {
            return $body($sup)->guarantee(
                IO::delay(function () use ($sup) {
                    foreach ($sup->fibers as $fiber) {
                        $fiber->requestCancel();
                    }
                    $sup->fibers = [];
                })
            );
        });
    }

    /**
     * Spawn a fiber under this supervisor's scope.
     *
     * @template A
     * @param IO<A> $io
     * @return IO<IOFiber<A>>
     */
    public function supervise(IO $io): IO
    {
        return $io->start()->map(function (IOFiber $fiber) {
            $this->fibers[] = $fiber;
            return $fiber;
        });
    }
}
