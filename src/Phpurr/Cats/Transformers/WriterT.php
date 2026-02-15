<?php

declare(strict_types=1);

namespace Phpurr\Cats\Transformers;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Monad;

/**
 * WriterT<F, W, A> — a monad transformer that wraps Kind<F, array{A, W}>.
 *
 * Adds writer (log accumulation) capabilities to any monad stack F.
 * The inner value is a tuple array{0: A, 1: W} where A is the result
 * and W is the accumulated log/writer output.
 *
 * W must have a Monoid instance (combine + empty). The Monoid operations
 * are passed to the instances, not stored in WriterT itself.
 *
 * @template F The outer effect type constructor
 * @template W The log/writer type
 * @template A The value type
 * @implements Kind<Kind<Kind<WriterTKind, F>, W>, A>
 */
final class WriterT implements Kind, BrandAware
{
    /**
     * @param Kind<F, array{A, W}> $value The wrapped value
     */
    private function __construct(
        private readonly Kind $value,
    ) {
    }

    /**
     * @return class-string The brand class for WriterT.
     */
    public static function brand(): string
    {
        return WriterTKind::class;
    }

    /**
     * Wrap a Kind<F, array{A, W}> into a WriterT.
     *
     * @template G
     * @template W2
     * @template B
     * @param Kind<G, array{B, W2}> $value
     * @return WriterT<G, W2, B>
     */
    public static function of(Kind $value): self
    {
        return new self($value);
    }

    /**
     * Lift a pure value into WriterT with an empty log.
     *
     * @template G
     * @template W2
     * @template B
     * @param Applicative<G> $F
     * @param W2 $emptyW The monoid empty for W
     * @param B $a
     * @return WriterT<G, W2, B>
     */
    public static function pure(Applicative $F, mixed $emptyW, mixed $a): self
    {
        return new self($F->pure([$a, $emptyW]));
    }

    /**
     * Write to the log with a null value.
     *
     * @template G
     * @template W2
     * @param Applicative<G> $F
     * @param W2 $w
     * @return WriterT<G, W2, null>
     */
    public static function tell(Applicative $F, mixed $w): self
    {
        return new self($F->pure([null, $w]));
    }

    /**
     * Lift a Kind<F, A> into WriterT by pairing it with an empty log.
     *
     * @template G
     * @template W2
     * @template B
     * @param Functor<G> $F
     * @param W2 $emptyW The monoid empty for W
     * @param Kind<G, B> $fa
     * @return WriterT<G, W2, B>
     */
    public static function liftF(Functor $F, mixed $emptyW, Kind $fa): self
    {
        return new self($F->map($fa, fn(mixed $a) => [$a, $emptyW]));
    }

    /**
     * Safe downcast from Kind to WriterT.
     *
     * @template G
     * @template W2
     * @template B
     * @param Kind<Kind<Kind<WriterTKind, G>, W2>, B> $kind
     * @return WriterT<G, W2, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Unwrap the WriterT, returning the raw Kind<F, array{A, W}>.
     *
     * @return Kind<F, array{A, W}>
     */
    public function value(): Kind
    {
        return $this->value;
    }

    /**
     * Alias for value(). Returns the raw Kind<F, array{A, W}>.
     *
     * @return Kind<F, array{A, W}>
     */
    public function run(): Kind
    {
        return $this->value;
    }

    /**
     * Extract just the log W from the computation, discarding the value.
     *
     * @param Functor<F> $F
     * @return Kind<F, W>
     */
    public function written(Functor $F): Kind
    {
        return $F->map($this->value, fn(array $pair) => $pair[1]);
    }

    /**
     * Extract just the value A from the computation, discarding the log.
     *
     * @param Functor<F> $F
     * @return Kind<F, A>
     */
    public function runA(Functor $F): Kind
    {
        return $F->map($this->value, fn(array $pair) => $pair[0]);
    }

    /**
     * Map over the value A, leaving the log W unchanged.
     *
     * @template B
     * @param Functor<F> $F
     * @param callable(A): B $f
     * @return WriterT<F, W, B>
     */
    public function map(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(array $pair) => [$f($pair[0]), $pair[1]]),
        );
    }

    /**
     * Monadic bind: fn(A) => WriterT<F, W, B>.
     *
     * Requires a combine function to merge logs from the original
     * computation and the result of f.
     *
     * @template B
     * @param Monad<F> $F
     * @param callable(W, W): W $combine The monoid combine operation
     * @param callable(A): WriterT<F, W, B> $f
     * @return WriterT<F, W, B>
     */
    public function flatMap(Monad $F, callable $combine, callable $f): self
    {
        return new self(
            $F->flatMap($this->value, function (array $pair) use ($F, $combine, $f) {
                [$a, $w1] = $pair;
                $wt = self::fix($f($a));
                return $F->map($wt->value, fn(array $pair2) => [$pair2[0], $combine($w1, $pair2[1])]);
            }),
        );
    }

    /**
     * Map over the log W, leaving the value A unchanged.
     *
     * @template W2
     * @param Functor<F> $F
     * @param callable(W): W2 $f
     * @return WriterT<F, W2, A>
     */
    public function mapWritten(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(array $pair) => [$pair[0], $f($pair[1])]),
        );
    }

    /**
     * Map over both the value and the log simultaneously.
     *
     * @template B
     * @template W2
     * @param Functor<F> $F
     * @param callable(A, W): array{B, W2} $f
     * @return WriterT<F, W2, B>
     */
    public function mapBoth(Functor $F, callable $f): self
    {
        return new self(
            $F->map($this->value, fn(array $pair) => $f($pair[0], $pair[1])),
        );
    }

    /**
     * Apply a natural transformation on the outer effect F.
     *
     * @template G
     * @param callable(Kind<F, array{A, W}>): Kind<G, array{A, W}> $f
     * @return WriterT<G, W, A>
     */
    public function mapK(callable $f): self
    {
        return new self($f($this->value));
    }

    /**
     * Reset the log to the monoid empty, keeping the value.
     *
     * @param Functor<F> $F
     * @param W $emptyW The monoid empty for W
     * @return WriterT<F, W, A>
     */
    public function reset(Functor $F, mixed $emptyW): self
    {
        return new self(
            $F->map($this->value, fn(array $pair) => [$pair[0], $emptyW]),
        );
    }
}
