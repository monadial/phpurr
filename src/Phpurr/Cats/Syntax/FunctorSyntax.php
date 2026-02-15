<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Functor;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Map a function over a functor.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(21) |> map(fn($x) => $x * 2);
 *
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

/**
 * Replace the value inside a functor with a constant.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(42) |> as_(true);  // Some(true)
 *
 * @template B
 * @param B $value
 * @return callable(Kind): Kind
 */
function as_(mixed $value): \Closure
{
    return map(fn(mixed $_) => $value);
}

/**
 * Replace the value inside a functor with null (void the content).
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(42) |> void_();  // Some(null)
 *
 * @return callable(Kind): Kind
 */
function void_(): \Closure
{
    return as_(null);
}
