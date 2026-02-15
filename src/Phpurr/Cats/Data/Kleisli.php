<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\Functor;

/**
 * Kleisli arrow: wraps a function A => Kind<F, B>.
 *
 * Also known as a ReaderT (reader monad transformer) when viewed as a monad
 * over B with A as the environment type.
 *
 * Kleisli enables composition of monadic functions:
 *   f: A => F[B]  and  g: B => F[C]  compose to  f >=> g: A => F[C]
 *
 * Implements Kind so it can be used with KleisliInstances (Monad instance).
 * The brand encoding is simplified: Kind<KleisliKind, B> with F and A implicit.
 *
 * @template F  The effect/monad type constructor brand
 * @template A  The input type
 * @template B  The output type (wrapped in F)
 * @implements Kind<KleisliKind, B>
 */
final class Kleisli implements Kind
{
    /**
     * @var callable(A): Kind<F, B>
     */
    private readonly mixed $run;

    /**
     * @param callable(A): Kind<F, B> $run
     */
    private function __construct(callable $run)
    {
        $this->run = $run;
    }

    /**
     * Create a Kleisli from a function A => Kind<F, B>.
     *
     * @template F2
     * @template A2
     * @template B2
     * @param callable(A2): Kind<F2, B2> $run
     * @return Kleisli<F2, A2, B2>
     */
    public static function of(callable $run): self
    {
        return new self($run);
    }

    /**
     * Lift a pure value into a Kleisli that ignores its input.
     *
     * @template F2
     * @template A2
     * @param Monad<F2> $F
     * @param A2 $a
     * @return Kleisli<F2, mixed, A2>
     */
    public static function pure(Monad $F, mixed $a): self
    {
        return new self(fn(mixed $_) => $F->pure($a));
    }

    /**
     * The identity Kleisli: wraps the input in the monad.
     * Equivalent to fn($a) => $F->pure($a).
     *
     * @template F2
     * @param Monad<F2> $F
     * @return Kleisli<F2, mixed, mixed>
     */
    public static function ask(Monad $F): self
    {
        return new self(fn(mixed $a) => $F->pure($a));
    }

    /**
     * Lift a pure function into a Kleisli by wrapping the result in the monad.
     *
     * @template F2
     * @template A2
     * @template B2
     * @param Monad<F2> $F
     * @param callable(A2): B2 $f
     * @return Kleisli<F2, A2, B2>
     */
    public static function liftM(Monad $F, callable $f): self
    {
        return new self(fn(mixed $a) => $F->pure($f($a)));
    }

    /**
     * Safe downcast from Kind<KleisliKind, B> to Kleisli<F, A, B>.
     *
     * @template F2
     * @template A2
     * @template B2
     * @param Kind<KleisliKind, B2> $kind
     * @return Kleisli<F2, A2, B2>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Execute the wrapped function with the given input.
     *
     * @param A $a
     * @return Kind<F, B>
     */
    public function run(mixed $a): Kind
    {
        return ($this->run)($a);
    }

    /**
     * Map over the result of this Kleisli using a Functor for F.
     *
     * Kleisli(run).map(f) = Kleisli(a => F.map(run(a), f))
     *
     * @template C
     * @param Functor<F> $F
     * @param callable(B): C $f
     * @return Kleisli<F, A, C>
     */
    public function map(Functor $F, callable $f): self
    {
        $run = $this->run;
        return new self(fn(mixed $a) => $F->map($run($a), $f));
    }

    /**
     * Monadic bind (flatMap) for Kleisli.
     *
     * Kleisli(run).flatMap(f) = Kleisli(a => F.flatMap(run(a), b => f(b).run(a)))
     *
     * The key insight: both this Kleisli and the one returned by f receive
     * the same input a (the "environment").
     *
     * @template C
     * @param Monad<F> $F
     * @param callable(B): Kleisli<F, A, C> $f
     * @return Kleisli<F, A, C>
     */
    public function flatMap(Monad $F, callable $f): self
    {
        $run = $this->run;
        return new self(fn(mixed $a) => $F->flatMap(
            $run($a),
            fn(mixed $b) => $f($b)->run($a),
        ));
    }

    /**
     * Kleisli composition (fish operator >=>).
     *
     * this: A => F[B], next: B => F[C]  =>  A => F[C]
     *
     * @template C
     * @param Monad<F> $F
     * @param Kleisli<F, B, C> $next
     * @return Kleisli<F, A, C>
     */
    public function andThen(Monad $F, Kleisli $next): self
    {
        $run = $this->run;
        return new self(fn(mixed $a) => $F->flatMap(
            $run($a),
            fn(mixed $b) => $next->run($b),
        ));
    }

    /**
     * Chain this Kleisli's output through a monadic function.
     *
     * Like andThen but takes a raw callable instead of a Kleisli.
     *
     * @template C
     * @param Monad<F> $F
     * @param callable(B): Kind<F, C> $f
     * @return Kleisli<F, A, C>
     */
    public function andThenF(Monad $F, callable $f): self
    {
        return $this->andThen($F, self::of($f));
    }

    /**
     * Reverse Kleisli composition.
     *
     * before: Z => F[A], this: A => F[B]  =>  Z => F[B]
     *
     * @template Z
     * @param Monad<F> $F
     * @param Kleisli<F, Z, A> $before
     * @return Kleisli<F, Z, B>
     */
    public function compose(Monad $F, Kleisli $before): self
    {
        return $before->andThen($F, $this);
    }

    /**
     * Modify the input before passing it to this Kleisli.
     *
     * Kleisli(run).local(f) = Kleisli(a => run(f(a)))
     *
     * @template AA
     * @param callable(AA): A $f
     * @return Kleisli<F, AA, B>
     */
    public function local(callable $f): self
    {
        $run = $this->run;
        return new self(fn(mixed $a) => $run($f($a)));
    }
}
