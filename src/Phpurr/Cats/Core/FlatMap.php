<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Allows sequencing context-dependent computations.
 *
 * Laws:
 * - Associativity: flatMap(flatMap(fa, f), g) === flatMap(fa, a => flatMap(f(a), g))
 *
 * @template F
 * @extends Apply<F>
 */
interface FlatMap extends Apply
{
    /**
     * @template A
     * @template B
     * @param Kind<F, A> $fa
     * @param callable(A): Kind<F, B> $f
     * @return Kind<F, B>
     */
    public function flatMap(Kind $fa, callable $f): Kind;

    /**
     * @template A
     * @param Kind<F, Kind<F, A>> $ffa
     * @return Kind<F, A>
     */
    public function flatten(Kind $ffa): Kind;

    /**
     * Stack-safe monadic recursion.
     *
     * @template A
     * @template B
     * @param A $init
     * @param callable(A): Kind<F, \Phpurr\Cats\Data\Either> $f
     * @return Kind<F, B>
     */
    public function tailRecM(mixed $init, callable $f): Kind;
}
