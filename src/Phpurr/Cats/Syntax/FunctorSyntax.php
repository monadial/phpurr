<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * @template A
 * @template B
 * @param callable(A): B $f
 * @return callable(Kind): Kind
 */
function map(callable $f): \Closure
{
    return function (Kind $fa) use ($f): Kind {
        $brand = brandOf($fa);
        /** @var Functor $functor */
        $functor = TypeclassRegistry::global()->resolve($brand, Functor::class);
        return $functor->map($fa, $f);
    };
}
