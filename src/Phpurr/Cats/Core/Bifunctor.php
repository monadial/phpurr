<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Functor over two type parameters.
 *
 * @template F
 */
interface Bifunctor
{
    /**
     * @template A
     * @template B
     * @template C
     * @template D
     * @param Kind<Kind<F, A>, B> $fab
     * @param callable(A): C $f
     * @param callable(B): D $g
     * @return Kind<Kind<F, C>, D>
     */
    public function bimap(Kind $fab, callable $f, callable $g): Kind;

    /**
     * @template A
     * @template B
     * @template C
     * @param Kind<Kind<F, A>, B> $fab
     * @param callable(A): C $f
     * @return Kind<Kind<F, C>, B>
     */
    public function leftMap(Kind $fab, callable $f): Kind;
}
