<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * @template A
 * @template B
 * @param B $initial
 * @param callable(B, A): B $f
 * @return callable(Kind): B
 */
function foldLeft(mixed $initial, callable $f): \Closure
{
    return function (Kind $fa) use ($initial, $f): mixed {
        $brand = brandOf($fa);
        /** @var Foldable $foldable */
        $foldable = TypeclassRegistry::global()->resolve($brand, Foldable::class);
        return $foldable->foldLeft($fa, $initial, $f);
    };
}
