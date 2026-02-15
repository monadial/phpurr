<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * @template F
 * @extends SemigroupK<F>
 */
interface MonoidK extends SemigroupK
{
    /**
     * @template A
     * @return Kind<F, A>
     */
    public function emptyK(): Kind;
}
