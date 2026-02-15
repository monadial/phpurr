<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Higher-kinded type with two type parameters.
 *
 * Kind2<F, A, B> represents F[A, B] (e.g., Either<E, A>).
 * Encoded as Kind<Kind<F, A>, B> via currying.
 *
 * @template F The brand
 * @template A The first type parameter
 * @template B The second type parameter
 * @extends Kind<Kind<F, A>, B>
 */
interface Kind2 extends Kind
{
}
