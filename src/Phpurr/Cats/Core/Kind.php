<?php

declare(strict_types=1);

namespace Phpurr\Cats\Core;

/**
 * Marker interface for higher-kinded types.
 *
 * Kind<F, A> represents the application of type constructor F to type A.
 * In Haskell: F A. In Scala: F[A].
 *
 * @template F The brand (type constructor marker)
 * @template A The type parameter
 */
interface Kind
{
}
