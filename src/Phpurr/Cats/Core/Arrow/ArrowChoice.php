<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core\Arrow;

use Phpurr\Cats\Core\Kind;

/**
 * @template F
 * @extends Arrow<F>
 */
interface ArrowChoice extends Arrow
{
    /**
     * @template A
     * @template B
     * @template C
     * @template D
     * @param Kind<Kind<F, A>, C> $f
     * @param Kind<Kind<F, B>, D> $g
     * @return Kind<Kind<F, A|B>, C|D>
     */
    public function choose(Kind $f, Kind $g): Kind;
}
