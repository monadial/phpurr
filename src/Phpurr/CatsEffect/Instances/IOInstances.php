<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\MonadError;
use Phpurr\CatsEffect\IO;

/**
 * Typeclass instances for IO: Monad, MonadError.
 *
 * @implements MonadError<IOKind, \Throwable>
 */
final class IOInstances implements MonadError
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
}
