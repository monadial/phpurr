<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Monad;

/**
 * ContT<F, R, A> -- a monad transformer that wraps a CPS (continuation-passing style)
 * computation: callable(callable(A): Kind<F, R>): Kind<F, R>.
 *
 * Instead of directly producing Kind<F, A>, the computation receives a "continuation"
 * callback fn(A) => Kind<F, R> and decides what to do with it.
 *
 * @template F The outer effect type constructor
 * @template R The final result type of the continuation
 * @template A The value type
 * @implements Kind<Kind<Kind<ContTKind, F>, R>, A>
 */
final class ContT implements Kind, BrandAware
{
    /**
     * @param callable(callable(A): Kind<F, R>): Kind<F, R> $run The CPS computation
     */
    private function __construct(
        private readonly mixed $run,
    ) {
    }

    /**
     * @return class-string The brand class for ContT.
     */
    public static function brand(): string
    {
        return ContTKind::class;
    }

    /**
     * Wrap a raw CPS function into a ContT.
     *
     * @template G
     * @template R2
     * @template B
     * @param callable(callable(B): Kind<G, R2>): Kind<G, R2> $run
     * @return ContT<G, R2, B>
     */
    public static function of(callable $run): self
    {
        return new self($run);
    }

    /**
     * Lift a value into ContT: applies the continuation to the value.
     *
     * @template G
     * @template R2
     * @template B
     * @param Monad<G> $F
     * @param B $a
     * @return ContT<G, R2, B>
     */
    public static function pure(Monad $F, mixed $a): self
    {
        return new self(fn(callable $k) => $k($a));
    }

    /**
     * Lift a Kind<F, A> into ContT by flatMapping with the continuation.
     *
     * @template G
     * @template R2
     * @template B
     * @param Monad<G> $F
     * @param Kind<G, B> $fa
     * @return ContT<G, R2, B>
     */
    public static function liftF(Monad $F, Kind $fa): self
    {
        return new self(fn(callable $k) => $F->flatMap($fa, $k));
    }

    /**
     * Safe downcast from Kind to ContT.
     *
     * @template G
     * @template R2
     * @template B
     * @param Kind<Kind<Kind<ContTKind, G>, R2>, B> $kind
     * @return ContT<G, R2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Execute the CPS computation with a continuation.
     *
     * @param callable(A): Kind<F, R> $k The continuation
     * @return Kind<F, R>
     */
    public function run(callable $k): Kind
    {
        return ($this->run)($k);
    }

    /**
     * Map over the value A inside the CPS computation.
     *
     * @template B
     * @param callable(A): B $f
     * @return ContT<F, R, B>
     */
    public function map(callable $f): self
    {
        return new self(fn(callable $k) => $this->run(fn(mixed $a) => $k($f($a))));
    }

    /**
     * Monadic bind: fn(A) => ContT<F, R, B>.
     *
     * @template B
     * @param callable(A): ContT<F, R, B> $f
     * @return ContT<F, R, B>
     */
    public function flatMap(callable $f): self
    {
        return new self(fn(callable $k) => $this->run(fn(mixed $a) => self::fix($f($a))->run($k)));
    }

    /**
     * Apply a natural transformation on the outer effect F.
     *
     * @template G
     * @param callable(Kind<F, R>): Kind<G, R> $f
     * @return ContT<G, R, A>
     */
    public function mapK(callable $f): self
    {
        return new self(fn(callable $k) => $f($this->run($k)));
    }

    /**
     * Evaluate the CPS computation with the identity continuation (pure).
     *
     * @param Monad<F> $F
     * @return Kind<F, A>
     */
    public function eval(Monad $F): Kind
    {
        return $this->run(fn(mixed $a) => $F->pure($a));
    }
}
