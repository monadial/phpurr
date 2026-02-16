<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\CatsEffect\Core\Sync;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Outcome;

/**
 * Typeclass instances for IO: Monad, MonadError, MonadCancel, Sync.
 *
 * @implements Sync<IOKind>
 */
final class IOInstances implements Sync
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
}
