<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Data\Either;
use Phpurr\Cats\Transformers\EitherT;
use Phpurr\Cats\Transformers\EitherTKind;

/**
 * Typeclass instances for EitherT<F, E, _>: Monad, MonadError.
 *
 * Parameterized by a Monad<F> instance for the base monad.
 *
 * @template F The base monad's brand
 * @template E The error type
 * @implements Monad<Kind<Kind<EitherTKind, F>, E>>
 * @implements MonadError<Kind<Kind<EitherTKind, F>, E>, E>
 */
final class EitherTInstances implements Monad, MonadError
{
    /**
     * @param Monad<F> $F The base monad instance
     */
    public function __construct(
        private readonly Monad $F,
    ) {
    }

    // --- Invariant ---

    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    public function map(Kind $fa, callable $f): Kind
    {
        return EitherT::fix($fa)->map($this->F, $f);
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
        return EitherT::right($this->F, $a);
    }

    // --- FlatMap ---

    public function flatMap(Kind $fa, callable $f): Kind
    {
        return EitherT::fix($fa)->flatMap($this->F, $f);
    }

    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(Kind $fa) => $fa);
    }

    public function tailRecM(mixed $init, callable $f): Kind
    {
        // Stack-safe monadic recursion for EitherT
        // $f returns EitherT<F, E, Either<A, B>> where Left means continue and Right means done
        // We use the convention: ['left', value] to continue, ['right', value] to stop
        return EitherT::of(
            $this->F->tailRecM($init, function (mixed $current) use ($f) {
                $etResult = EitherT::fix($f($current));
                return $this->F->map($etResult->value(), function (Kind $either) {
                    $e = Either::fix($either);
                    if ($e->isLeft()) {
                        // EitherT is Left(error) — stop recursion, return the Left
                        return ['right', Either::left($e->match(fn($l) => $l, fn($r) => $r))];
                    }
                    // EitherT is Right(inner) — inner is the tailRecM step value
                    $inner = $e->getOrElse(null);
                    if (is_array($inner) && isset($inner[0])) {
                        if ($inner[0] === 'right') {
                            return ['right', Either::right($inner[1])];
                        }
                        return ['left', $inner[1]];
                    }
                    return ['right', Either::right($inner)];
                });
            }),
        );
    }

    // --- MonadError ---

    public function raiseError(mixed $e): Kind
    {
        return EitherT::left($this->F, $e);
    }

    public function handleErrorWith(Kind $fa, callable $f): Kind
    {
        $et = EitherT::fix($fa);
        return EitherT::of(
            $this->F->flatMap($et->value(), function (Kind $either) use ($f) {
                $e = Either::fix($either);
                if ($e->isLeft()) {
                    $error = $e->match(fn($l) => $l, fn($r) => $r);
                    return EitherT::fix($f($error))->value();
                }
                return $this->F->pure($e);
            }),
        );
    }

    public function handleError(Kind $fa, callable $f): Kind
    {
        return $this->handleErrorWith($fa, fn(mixed $e) => EitherT::right($this->F, $f($e)));
    }

    public function attempt(Kind $fa): Kind
    {
        $et = EitherT::fix($fa);
        return EitherT::of(
            $this->F->map($et->value(), function (Kind $either) {
                $e = Either::fix($either);
                // Convert Either<E, A> to Either<never, Either<E, A>>
                // So both Left and Right get wrapped in a Right
                return Either::right($e);
            }),
        );
    }

    public function ensure(Kind $fa, mixed $error, callable $predicate): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) => $predicate($a)
            ? EitherT::right($this->F, $a)
            : EitherT::left($this->F, $error));
    }
}
