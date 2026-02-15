<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\SemigroupK;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Combine two type constructor values using SemigroupK.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::none() |> combineK_(Option::some(42));
 *
 * @param Kind $other
 * @return callable(Kind): Kind
 */
function combineK_(Kind $other): \Closure
{
    return function (Kind $fa) use ($other): Kind {
        $brand = brandOf($fa);
        /** @var SemigroupK $sk */
        $sk = TypeclassRegistry::global()->resolve($brand, SemigroupK::class);

        return $sk->combineK($fa, $other);
    };
}
