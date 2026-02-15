<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Traverse — apply an applicative effect across a structure.
 *
 * @template F
 * @extends Functor<F>
 * @extends Foldable<F>
 */
interface Traverse extends Functor, Foldable
{
    /**
     * @template G
     * @template A
     * @template B
     * @param Applicative<G> $applicative
     * @param Kind<F, A> $fa
     * @param callable(A): Kind<G, B> $f
     * @return Kind<G, Kind<F, B>>
     */
    public function traverse(Applicative $applicative, Kind $fa, callable $f): Kind;

    /**
     * @template G
     * @template A
     * @param Applicative<G> $applicative
     * @param Kind<F, Kind<G, A>> $fga
     * @return Kind<G, Kind<F, A>>
     */
    public function sequence(Applicative $applicative, Kind $fga): Kind;
}
