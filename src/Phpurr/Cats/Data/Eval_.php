<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Eval is a data type for controlling evaluation: lazy, eager, and memoized.
 * Supports stack-safe monadic composition via trampolining.
 *
 * Variants:
 * - Now: eager, already evaluated
 * - Later: lazy, memoized (evaluated at most once)
 * - Always: lazy, not memoized (re-evaluated each time)
 * - Defer: lazy thunk to another Eval (for stack safety)
 *
 * @template A
 * @implements Kind<EvalKind, A>
 */
abstract class Eval_ implements Kind, BrandAware
{
    /**
     * @return class-string The brand class for Eval_.
     */
    public static function brand(): string
    {
        return EvalKind::class;
    }

    /**
     * Evaluate and return the value. Stack-safe via trampolining.
     *
     * @return A
     */
    abstract public function value(): mixed;

    /**
     * Eager evaluation — value is computed immediately.
     *
     * @template B
     * @param B $value
     * @return Eval_<B>
     */
    public static function now(mixed $value): self
    {
        return new EvalNow($value);
    }

    /**
     * Lazy, memoized — evaluated at most once.
     *
     * @template B
     * @param callable(): B $thunk
     * @return Eval_<B>
     */
    public static function later(callable $thunk): self
    {
        return new EvalLater($thunk);
    }

    /**
     * Lazy, not memoized — re-evaluated each time.
     *
     * @template B
     * @param callable(): B $thunk
     * @return Eval_<B>
     */
    public static function always(callable $thunk): self
    {
        return new EvalAlways($thunk);
    }

    /**
     * Defer to another Eval — key to stack safety.
     *
     * @template B
     * @param callable(): Eval_<B> $thunk
     * @return Eval_<B>
     */
    public static function defer(callable $thunk): self
    {
        return new EvalDefer($thunk);
    }

    /**
     * @template B
     * @param callable(A): B $f
     * @return Eval_<B>
     */
    public function map(callable $f): self
    {
        return new EvalFlatMap($this, fn(mixed $a) => Eval_::now($f($a)));
    }

    /**
     * @template B
     * @param callable(A): Eval_<B> $f
     * @return Eval_<B>
     */
    public function flatMap(callable $f): self
    {
        return new EvalFlatMap($this, $f);
    }

    /**
     * Safely downcast from Kind<EvalKind, A> to Eval_<A>.
     *
     * @template B
     * @param Kind<EvalKind, B> $kind
     * @return Eval_<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }

    /**
     * Stack-safe evaluation via trampolining.
     * Iteratively resolves Defer and FlatMap chains without growing the call stack.
     *
     * @template T
     * @param Eval_<T> $eval
     * @return T
     */
    public static function trampoline(Eval_ $eval): mixed
    {
        $current = $eval;
        /** @var list<callable> */
        $stack = [];

        while (true) {
            if ($current instanceof EvalFlatMap) {
                $source = $current->source;
                if ($source instanceof EvalFlatMap) {
                    // Reassociate: (source.flatMap(f)).flatMap(g) => source.flatMap(a => f(a).flatMap(g))
                    $outerFn = $current->fn;
                    $innerFn = $source->fn;
                    $current = new EvalFlatMap(
                        $source->source,
                        fn(mixed $a) => new EvalFlatMap($innerFn($a), $outerFn),
                    );
                } else {
                    $stack[] = $current->fn;
                    $current = $source;
                }
            } elseif ($current instanceof EvalDefer) {
                $current = ($current->thunk)();
            } elseif ($current instanceof EvalNow) {
                $result = $current->rawValue;
                if ($stack === []) {
                    return $result;
                }
                $fn = array_pop($stack);
                $current = $fn($result);
            } elseif ($current instanceof EvalLater) {
                $result = $current->value();
                if ($stack === []) {
                    return $result;
                }
                $fn = array_pop($stack);
                $current = $fn($result);
            } elseif ($current instanceof EvalAlways) {
                $result = ($current->thunk)();
                if ($stack === []) {
                    return $result;
                }
                $fn = array_pop($stack);
                $current = $fn($result);
            } else {
                // Unknown type, force evaluation
                $result = $current->value();
                if ($stack === []) {
                    return $result;
                }
                $fn = array_pop($stack);
                $current = $fn($result);
            }
        }
    }
}
