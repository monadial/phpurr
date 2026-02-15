<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Foldable;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Left-associative eager fold.
 *
 * PHP 8.5 pipe usage:
 *   $sum = $list |> foldLeft(0, fn($acc, $x) => $acc + $x);
 *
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

/**
 * Collect all values into an array via foldLeft.
 *
 * PHP 8.5 pipe usage:
 *   $items = $chain |> toList();
 *
 * @return callable(Kind): list<mixed>
 */
function toList(): \Closure
{
    return foldLeft([], fn(array $acc, mixed $x) => [...$acc, $x]);
}

/**
 * Check if any element satisfies the predicate.
 *
 * PHP 8.5 pipe usage:
 *   $hasPositive = $list |> exists_(fn($x) => $x > 0);
 *
 * @param callable(mixed): bool $predicate
 * @return callable(Kind): bool
 */
function exists_(callable $predicate): \Closure
{
    return function (Kind $fa) use ($predicate): bool {
        $brand = brandOf($fa);
        /** @var Foldable $foldable */
        $foldable = TypeclassRegistry::global()->resolve($brand, Foldable::class);

        return $foldable->foldLeft($fa, false, fn(bool $acc, mixed $x) => $acc || $predicate($x));
    };
}

/**
 * Check if all elements satisfy the predicate.
 *
 * PHP 8.5 pipe usage:
 *   $allPositive = $list |> forAll_(fn($x) => $x > 0);
 *
 * @param callable(mixed): bool $predicate
 * @return callable(Kind): bool
 */
function forAll_(callable $predicate): \Closure
{
    return function (Kind $fa) use ($predicate): bool {
        $brand = brandOf($fa);
        /** @var Foldable $foldable */
        $foldable = TypeclassRegistry::global()->resolve($brand, Foldable::class);

        return $foldable->foldLeft($fa, true, fn(bool $acc, mixed $x) => $acc && $predicate($x));
    };
}

/**
 * Count the number of elements.
 *
 * PHP 8.5 pipe usage:
 *   $count = $chain |> size_();
 *
 * @return callable(Kind): int
 */
function size_(): \Closure
{
    return foldLeft(0, fn(int $acc, mixed $_) => $acc + 1);
}

/**
 * Check if the structure contains a specific value (using ===).
 *
 * PHP 8.5 pipe usage:
 *   $has42 = $list |> contains_(42);
 *
 * @param mixed $value
 * @return callable(Kind): bool
 */
function contains_(mixed $value): \Closure
{
    return exists_(fn(mixed $x) => $x === $value);
}
