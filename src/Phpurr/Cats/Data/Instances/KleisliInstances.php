<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Data\Kleisli;
use Phpurr\Cats\Data\KleisliKind;

/**
 * Monad instance for Kleisli<F, R, _> when F is a Monad.
 *
 * This treats Kleisli as a monad over its output type B,
 * with the input type R (environment) and effect F held fixed.
 *
 * @template F  The underlying monad brand
 * @template R  The environment/input type
 * @implements Monad<KleisliKind>
 */
final class KleisliInstances implements Monad
{
    /**
     * @param Monad<F> $F The underlying monad instance
     */
    public function __construct(
        private readonly Monad $F,
    ) {
    }

    // --- Invariant ---

    /**
     * @param Kleisli<F, R, A> $fa
     * @param callable(A): B $f
     * @param callable(B): A $g
     * @return Kleisli<F, R, B>
     */
    public function imap(Kind $fa, callable $f, callable $g): Kind
    {
        return $this->map($fa, $f);
    }

    // --- Functor ---

    /**
     * @param Kleisli<F, R, A> $fa
     * @param callable(A): B $f
     * @return Kleisli<F, R, B>
     */
    public function map(Kind $fa, callable $f): Kind
    {
        return Kleisli::fix($fa)->map($this->F, $f);
    }

    // --- Apply ---

    /**
     * @param Kleisli<F, R, callable(A): B> $ff
     * @param Kleisli<F, R, A> $fa
     * @return Kleisli<F, R, B>
     */
    public function ap(Kind $ff, Kind $fa): Kind
    {
        return $this->flatMap($ff, fn(callable $f) => $this->map($fa, $f));
    }

    /**
     * @param Kleisli<F, R, A> $fa
     * @param Kleisli<F, R, B> $fb
     * @param callable(A, B): C $f
     * @return Kleisli<F, R, C>
     */
    public function map2(Kind $fa, Kind $fb, callable $f): Kind
    {
        return $this->flatMap($fa, fn(mixed $a) =>
            $this->map($fb, fn(mixed $b) => $f($a, $b)));
    }

    // --- Applicative ---

    /**
     * @param A $a
     * @return Kleisli<F, R, A>
     */
    public function pure(mixed $a): Kind
    {
        return Kleisli::pure($this->F, $a);
    }

    // --- FlatMap ---

    /**
     * @param Kleisli<F, R, A> $fa
     * @param callable(A): Kleisli<F, R, B> $f
     * @return Kleisli<F, R, B>
     */
    public function flatMap(Kind $fa, callable $f): Kind
    {
        return Kleisli::fix($fa)->flatMap($this->F, $f);
    }

    /**
     * @param Kleisli<F, R, Kleisli<F, R, A>> $ffa
     * @return Kleisli<F, R, A>
     */
    public function flatten(Kind $ffa): Kind
    {
        return $this->flatMap($ffa, fn(mixed $fa) => $fa);
    }

    /**
     * Stack-safe monadic recursion for Kleisli.
     *
     * @template A
     * @template B
     * @param A $init
     * @param callable(A): Kleisli<F, R, array{0: 'left'|'right', 1: mixed}> $f
     * @return Kleisli<F, R, B>
     */
    public function tailRecM(mixed $init, callable $f): Kind
    {
        $F = $this->F;
        return Kleisli::of(function (mixed $r) use ($F, $init, $f) {
            return $F->tailRecM($init, fn(mixed $a) =>
                Kleisli::fix($f($a))->run($r));
        });
    }
}
