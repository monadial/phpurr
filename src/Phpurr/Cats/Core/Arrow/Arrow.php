<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core\Arrow;

use Phpurr\Cats\Core\Kind;

/**
 * @template F
 * @extends Category<F>
 */
interface Arrow extends Category
{
    /**
     * @template A
     * @template B
     * @param callable(A): B $f
     * @return Kind<Kind<F, A>, B>
     */
    public function lift(callable $f): Kind;

    /**
     * @template A
     * @template B
     * @template C
     * @param Kind<Kind<F, A>, B> $fa
     * @return Kind<Kind<F, array{A, C}>, array{B, C}>
     */
    public function first(Kind $fa): Kind;
}
