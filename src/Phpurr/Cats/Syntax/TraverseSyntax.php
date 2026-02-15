<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Applicative;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Traverse;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Traverse a structure with an effectful function.
 *
 * PHP 8.5 pipe usage:
 *   $result = $list |> traverse_(fn($x) => validate($x), $validatedApplicative);
 *
 * @param callable $f The effectful function
 * @param Applicative $applicative The target applicative
 * @return callable(Kind): Kind
 */
function traverse_(callable $f, Applicative $applicative): \Closure
{
    return function (Kind $fa) use ($f, $applicative): Kind {
        $brand = brandOf($fa);
        /** @var Traverse $traverse */
        $traverse = TypeclassRegistry::global()->resolve($brand, Traverse::class);

        return $traverse->traverse($applicative, $fa, $f);
    };
}

/**
 * Sequence effectful values inside a structure.
 *
 * PHP 8.5 pipe usage:
 *   $result = $listOfOptions |> sequence_($optionApplicative);
 *
 * @param Applicative $applicative The target applicative
 * @return callable(Kind): Kind
 */
function sequence_(Applicative $applicative): \Closure
{
    return function (Kind $fga) use ($applicative): Kind {
        $brand = brandOf($fga);
        /** @var Traverse $traverse */
        $traverse = TypeclassRegistry::global()->resolve($brand, Traverse::class);

        return $traverse->sequence($applicative, $fga);
    };
}
