<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\FlatMap;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * @template A
 * @template B
 * @param callable(A): Kind $f
 * @return callable(Kind): Kind
 */
function flatMap(callable $f): \Closure
{
    return function (Kind $fa) use ($f): Kind {
        $brand = brandOf($fa);
        /** @var FlatMap $flatMap */
        $flatMap = TypeclassRegistry::global()->resolve($brand, FlatMap::class);
        return $flatMap->flatMap($fa, $f);
    };
}

/**
 * @template A
 * @param A $default
 * @return callable(Kind): A
 */
function getOrElse(mixed $default): \Closure
{
    return function (Kind $fa) use ($default): mixed {
        // This works for Option and Either via their getOrElse method
        if (method_exists($fa, 'getOrElse')) {
            return $fa->getOrElse($default);
        }
        throw new \RuntimeException('getOrElse not supported for ' . get_class($fa));
    };
}
