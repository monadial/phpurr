<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Monad;

/**
 * StateT<F, S, A> -- a monad transformer that wraps a stateful computation
 * callable(S): Kind<F, array{A, S}>.
 *
 * Adds state-threading to any monad stack F.
 * When F is a Monad, StateT<F, S, A> is also a Monad over A (with S fixed as the state type).
 *
 * The tuple (A, S) is represented as array{0: A, 1: S}.
 *
 * @template F The outer effect type constructor
 * @template S The state type
 * @template A The result type
 * @implements Kind<Kind<Kind<StateTKind, F>, S>, A>
 */
final class StateT implements Kind, BrandAware
{
    /**
     * @param callable(S): Kind<F, array{A, S}> $run The stateful computation
     */
    private function __construct(
        private readonly mixed $run,
    ) {
    }

    /**
     * @return class-string The brand class for StateT.
     */
    public static function brand(): string
    {
        return StateTKind::class;
    }

    /**
     * Wrap a raw callable(S): Kind<F, array{A, S}> into a StateT.
     *
     * @template G
     * @template S2
     * @template B
     * @param callable(S2): Kind<G, array{B, S2}> $run
     * @return StateT<G, S2, B>
     */
    public static function of(callable $run): self
    {
        return new self($run);
    }

    /**
     * Lift a value into StateT: state passes through unchanged.
     *
     * @template G
     * @template S2
     * @template B
     * @param Applicative<G> $F
     * @param B $a
     * @return StateT<G, S2, B>
     */
    public static function pure(Applicative $F, mixed $a): self
    {
        return new self(fn(mixed $s) => $F->pure([$a, $s]));
    }

    /**
     * Get the current state as the result value.
     *
     * @template G
     * @template S2
     * @param Applicative<G> $F
     * @return StateT<G, S2, S2>
     */
    public static function get(Applicative $F): self
    {
        return new self(fn(mixed $s) => $F->pure([$s, $s]));
    }

    /**
     * Set the state, returning null as the result.
     *
     * @template G
     * @template S2
     * @param Applicative<G> $F
     * @param S2 $s
     * @return StateT<G, S2, null>
     */
    public static function set(Applicative $F, mixed $s): self
    {
        return new self(fn(mixed $_) => $F->pure([null, $s]));
    }

    /**
     * Modify the state with a function, returning null as the result.
     *
     * @template G
     * @template S2
     * @param Applicative<G> $F
     * @param callable(S2): S2 $f
     * @return StateT<G, S2, null>
     */
    public static function modify(Applicative $F, callable $f): self
    {
        return new self(fn(mixed $s) => $F->pure([null, $f($s)]));
    }

    /**
     * Inspect the state with a function, leaving state unchanged.
     *
     * @template G
     * @template S2
     * @template B
     * @param Applicative<G> $F
     * @param callable(S2): B $f
     * @return StateT<G, S2, B>
     */
    public static function inspect(Applicative $F, callable $f): self
    {
        return new self(fn(mixed $s) => $F->pure([$f($s), $s]));
    }

    /**
     * Lift a Kind<F, A> into StateT by pairing the result with the unchanged state.
     *
     * @template G
     * @template S2
     * @template B
     * @param Monad<G> $F
     * @param Kind<G, B> $fa
     * @return StateT<G, S2, B>
     */
    public static function liftF(Monad $F, Kind $fa): self
    {
        return new self(fn(mixed $s) => $F->map($fa, fn(mixed $a) => [$a, $s]));
    }

    /**
     * Safe downcast from Kind to StateT.
     *
     * @template G
     * @template S2
     * @template B
     * @param Kind<Kind<Kind<StateTKind, G>, S2>, B> $kind
     * @return StateT<G, S2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Execute the stateful computation with an initial state.
     *
     * @param S $s The initial state
     * @return Kind<F, array{A, S}>
     */
    public function run(mixed $s): Kind
    {
        return ($this->run)($s);
    }

    /**
     * Execute and extract only the result A, discarding the final state.
     *
     * @param Functor<F> $F
     * @param S $s The initial state
     * @return Kind<F, A>
     */
    public function runA(Functor $F, mixed $s): Kind
    {
        return $F->map($this->run($s), fn(array $pair) => $pair[0]);
    }

    /**
     * Execute and extract only the final state S, discarding the result.
     *
     * @param Functor<F> $F
     * @param S $s The initial state
     * @return Kind<F, S>
     */
    public function runS(Functor $F, mixed $s): Kind
    {
        return $F->map($this->run($s), fn(array $pair) => $pair[1]);
    }

    /**
     * Map over the result value A inside the stateful computation.
     *
     * @template B
     * @param Functor<F> $F
     * @param callable(A): B $f
     * @return StateT<F, S, B>
     */
    public function map(Functor $F, callable $f): self
    {
        return new self(
            fn(mixed $s) => $F->map(
                $this->run($s),
                fn(array $pair) => [$f($pair[0]), $pair[1]],
            ),
        );
    }

    /**
     * Monadic bind: fn(A) => StateT<F, S, B>.
     *
     * @template B
     * @param Monad<F> $F
     * @param callable(A): StateT<F, S, B> $f
     * @return StateT<F, S, B>
     */
    public function flatMap(Monad $F, callable $f): self
    {
        return new self(
            fn(mixed $s) => $F->flatMap(
                $this->run($s),
                fn(array $pair) => self::fix($f($pair[0]))->run($pair[1]),
            ),
        );
    }

    /**
     * Apply a natural transformation on the outer effect F.
     *
     * @template G
     * @param callable(Kind<F, array{A, S}>): Kind<G, array{A, S}> $f
     * @return StateT<G, S, A>
     */
    public function mapK(callable $f): self
    {
        $run = $this->run;
        return new self(fn(mixed $s) => $f($run($s)));
    }
}
