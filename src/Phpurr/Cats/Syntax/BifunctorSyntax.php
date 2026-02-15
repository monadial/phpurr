<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Bifunctor;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Map both sides of a bifunctor (e.g., Either, Ior, Tuple2).
 *
 * PHP 8.5 pipe usage:
 *   $result = Either::right(42) |> bimap_(fn($e) => "Error: $e", fn($x) => $x * 2);
 *
 * @template A
 * @template B
 * @template C
 * @template D
 * @param callable(A): C $f Left-side mapper
 * @param callable(B): D $g Right-side mapper
 * @return callable(Kind): Kind
 */
function bimap_(callable $f, callable $g): \Closure
{
    return function (Kind $fab) use ($f, $g): Kind {
        $brand = brandOf($fab);
        /** @var Bifunctor $bifunctor */
        $bifunctor = TypeclassRegistry::global()->resolve($brand, Bifunctor::class);

        return $bifunctor->bimap($fab, $f, $g);
    };
}

/**
 * Map the left side of a bifunctor.
 *
 * PHP 8.5 pipe usage:
 *   $result = Either::left('err') |> mapLeft_(fn($e) => "Error: $e");
 *
 * @template A
 * @template C
 * @param callable(A): C $f
 * @return callable(Kind): Kind
 */
function mapLeft_(callable $f): \Closure
{
    return function (Kind $fab) use ($f): Kind {
        $brand = brandOf($fab);
        /** @var Bifunctor $bifunctor */
        $bifunctor = TypeclassRegistry::global()->resolve($brand, Bifunctor::class);

        return $bifunctor->leftMap($fab, $f);
    };
}
