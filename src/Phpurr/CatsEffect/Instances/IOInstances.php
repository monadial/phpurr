<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\CatsEffect\Core\Async;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Outcome;
use Phpurr\CatsEffect\Std\Deferred;
use Phpurr\CatsEffect\Std\Ref;

/**
 * Typeclass instances for IO: full hierarchy up to Async.
 *
 * @implements Async<IOKind>
 */
final class IOInstances implements Async
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return IO::fix($fa)->map($f);
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        return $this->flatMap($ff, fn(callable $f) => $this->map($fa, $f));
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $this->map($fb, fn(mixed $b) => $f($a, $b)));
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return IO::pure($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return IO::fix($fa)->flatMap($f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        return $this->flatMap($f($init), function (mixed $either) use ($f): Kind {
            if (is_array($either) && isset($either[0])) {
                if ($either[0] === 'right') {
                    return IO::pure($either[1]);
                }
                return $this->tailRecM($either[1], $f);
            }
            return IO::pure($either);
        });
    }

    // --- MonadError ---

    public function raiseError(mixed $e): Kind
    {
        return IO::raiseError($e);
    }

    public function handleErrorWith(Kind $fa, callable $f): Kind
    {
        return IO::fix($fa)->handleErrorWith($f);
    }

    public function handleError(Kind $fa, callable $f): Kind
    {
        return $this->handleErrorWith($fa, fn(\Throwable $e) => IO::pure($f($e)));
    }

    public function attempt(Kind $fa): Kind
    {
        return IO::fix($fa)->attempt();
    }

    public function ensure(Kind $fa, mixed $error, callable $predicate): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) =>
            $predicate($a) ? IO::pure($a) : IO::raiseError($error)
        );
    }

    // --- MonadCancel ---

    public function canceled(): Kind
    {
        return IO::canceled();
    }

    public function onCancel(Kind $fa, Kind $fin): Kind
    {
        return IO::fix($fa)->onCancel(IO::fix($fin));
    }

    public function uncancelable(callable $body): Kind
    {
        return IO::uncancelable($body);
    }

    public function forceR(Kind $fa, Kind $fb): Kind
    {
        return $this->flatMap($fa, fn() => $fb);
    }

    public function guaranteeCase(Kind $fa, callable $fin): Kind
    {
        return IO::fix($fa)
            ->onCancel(IO::fix($fin(Outcome::canceled())))
            ->attempt()
            ->flatMap(function ($either) use ($fin) {
                return $either->match(
                    function (\Throwable $e) use ($fin) {
                        return IO::fix($fin(Outcome::errored($e)))
                            ->flatMap(function () use ($e) {
                                return IO::raiseError($e);
                            });
                    },
                    function ($a) use ($fin) {
                        return IO::fix($fin(Outcome::succeeded(IO::pure($a))))
                            ->map(function () use ($a) {
                                return $a;
                            });
                    },
                );
            });
    }

    public function bracket(Kind $acquire, callable $use, callable $release): Kind
    {
        return $this->flatMap($acquire, function ($resource) use ($use, $release) {
            return $this->guaranteeCase(
                $use($resource),
                function (Outcome $outcome) use ($resource, $release) {
                    return $release($resource);
                }
            );
        });
    }

    // --- Sync ---

    public function delay(callable $thunk): Kind
    {
        return IO::delay($thunk);
    }

    public function blocking(callable $thunk): Kind
    {
        return IO::blocking($thunk);
    }

    // --- GenSpawn ---

    public function start(Kind $fa): Kind
    {
        return IO::fix($fa)->start();
    }

    public function racePair(Kind $fa, Kind $fb): Kind
    {
        // Will be fully implemented in Phase 7 (Async)
        throw new \LogicException('racePair requires Async runtime support');
    }

    public function never(): Kind
    {
        return IO::never();
    }

    public function cede(): Kind
    {
        return IO::cede();
    }

    // --- GenConcurrent ---

    public function ref(mixed $a): Kind
    {
        return Ref::of($a);
    }

    public function deferred(): Kind
    {
        return Deferred::create();
    }

    // --- GenTemporal ---

    public function sleep(float $seconds): Kind
    {
        return IO::sleep($seconds);
    }

    public function timeoutTo(Kind $fa, float $seconds, Kind $fallback): Kind
    {
        // Start the effect as a fiber, then poll it with a deadline.
        // Uses cede to cooperatively yield between polls.
        return IO::fix($fa)->start()->flatMap(function ($fiber) use ($seconds, $fallback) {
            $deadline = microtime(true) + $seconds;

            // Recursive poll: check fiber outcome, yield, repeat until done or timeout
            $poll = null;
            $poll = function () use ($fiber, &$poll, &$deadline, $fallback): IO {
                return IO::delay(function () use ($fiber, &$deadline) {
                    return [$fiber->getOutcome(), microtime(true) >= $deadline];
                })->flatMap(function ($state) use ($fiber, &$poll, $fallback) {
                    [$outcome, $expired] = $state;
                    if ($outcome !== null) {
                        return $outcome->match(
                            fn(IO $r) => $r,
                            fn(\Throwable $e) => IO::raiseError($e),
                            fn() => IO::raiseError(new \RuntimeException('Canceled')),
                        );
                    }
                    if ($expired) {
                        $fiber->requestCancel();
                        return IO::fix($fallback);
                    }
                    return IO::cede()->flatMap(fn() => ($poll)());
                });
            };

            return $poll();
        });
    }

    // --- Async ---

    public function async(callable $cb): Kind
    {
        return IO::async($cb);
    }
}
