<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Core\Bifunctor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Data\Right;
use Phpurr\Cats\Data\Left;
use Phpurr\Cats\Data\EitherKind;

/**
 * Typeclass instances for Either<E, _>: Monad, MonadError, Traverse, Bifunctor.
 *
 * Right-biased: map/flatMap operate on the Right value; Left short-circuits.
 *
 * @template E The fixed error type
 * @implements Monad<Kind<EitherKind, E>>
 * @implements MonadError<Kind<EitherKind, E>, E>
 * @implements Traverse<Kind<EitherKind, E>>
 * @implements Bifunctor<EitherKind>
 */
final class EitherInstances implements Monad, MonadError, Traverse, Bifunctor
{
    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $e) => Either::left($e),
            fn(mixed $a) => Either::right($f($a)),
        );
    }

    // --- Apply ---

    public function ap(Kind $ff, Kind $fa): Kind
    {
        $eitherF = Either::fix($ff);
        return $eitherF->match(
            fn(mixed $e) => Either::left($e),
            fn(callable $f) => $this->map($fa, $f),
        );
    }

    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        $eitherA = Either::fix($fa);
        return $eitherA->match(
            fn(mixed $e) => Either::left($e),
            fn(mixed $a) => Either::fix($this->map($fb, fn(mixed $b) => $f($a, $b))),
        );
    }

    // --- Applicative ---

    public function pure(mixed $a): Kind
    {
        return Either::right($a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $e) => Either::left($e),
            fn(mixed $a) => $f($a),
        );
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        $current = $init;
        while (true) {
            $result = Either::fix($f($current));
            if ($result instanceof Left) {
                return $result;
            }
            /** @var Right $result */
            $inner = $result->value;
            if (is_array($inner) && isset($inner[0])) {
                if ($inner[0] === 'right') {
                    return Either::right($inner[1]);
                }
                $current = $inner[1];
            } else {
                return Either::right($inner);
            }
        }
    }

    // --- MonadError ---

    public function raiseError(mixed $e): Kind
    {
        return Either::left($e);
    }

    public function handleErrorWith(Kind $fa, callable $f): Kind
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $e) => $f($e),
            fn(mixed $a) => Either::right($a),
        );
    }

    public function handleError(Kind $fa, callable $f): Kind
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $e) => Either::right($f($e)),
            fn(mixed $a) => Either::right($a),
        );
    }

    public function attempt(Kind $fa): Kind
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $e) => Either::right(Either::left($e)),
            fn(mixed $a) => Either::right(Either::right($a)),
        );
    }

    public function ensure(Kind $fa, mixed $error, callable $predicate): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $predicate($a) ? Either::right($a) : Either::left($error));
    }

    // --- Foldable ---

    public function foldLeft(Kind $fa, mixed $b, callable $f): mixed
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $_) => $b,
            fn(mixed $a) => $f($b, $a),
        );
    }

    public function foldRight(Kind $fa, mixed $lb, callable $f): mixed
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $_) => $lb,
            fn(mixed $a) => $f($a, $lb),
        );
    }

    // --- Traverse ---

    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind
    {
        $either = Either::fix($fa);
        return $either->match(
            fn(mixed $e) => $applicative->pure(Either::left($e)),
            fn(mixed $a) => $applicative->map($f($a), fn(mixed $b) => Either::right($b)),
        );
    }

    public function sequence(Applicative $applicative, Kind $fga): Kind
    {
        return $this->traverse($applicative, $fga, fn(Kind $ga) => $ga);
    }

    // --- Bifunctor ---

    public function bimap(Kind $fab, callable $f, callable $g): Kind
    {
        $either = Either::fix($fab);
        return $either->match(
            fn(mixed $e) => Either::left($f($e)),
            fn(mixed $a) => Either::right($g($a)),
        );
    }

    public function leftMap(Kind $fab, callable $f): Kind
    {
        $either = Either::fix($fab);
        return $either->match(
            fn(mixed $e) => Either::left($f($e)),
            fn(mixed $a) => Either::right($a),
        );
    }
}
