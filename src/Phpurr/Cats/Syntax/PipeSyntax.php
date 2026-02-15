<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

/**
 * Generic pipe-friendly utility functions.
 *
 * These functions are designed for use with PHP 8.5's pipe operator (|>).
 * Each returns a unary closure suitable for piping:
 *
 *   $result = $value |> tap(fn($v) => log($v)) |> map(fn($x) => $x * 2);
 */

/**
 * Perform a side-effect and pass the value through unchanged.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(42) |> tap(fn($v) => var_dump($v));
 *
 * @template A
 * @param callable(A): void $f
 * @return callable(A): A
 */
function tap(callable $f): \Closure
{
    return function (mixed $value) use ($f): mixed {
        $f($value);

        return $value;
    };
}

/**
 * Transform value when condition is true, otherwise pass through.
 *
 * PHP 8.5 pipe usage:
 *   $result = $value |> when($isAdmin, fn($x) => $x->withRole('admin'));
 *
 * @template A
 * @param bool $condition
 * @param callable(A): A $f
 * @return callable(A): A
 */
function when(bool $condition, callable $f): \Closure
{
    return function (mixed $value) use ($condition, $f): mixed {
        return $condition ? $f($value) : $value;
    };
}

/**
 * Transform value when condition is false, otherwise pass through.
 *
 * @template A
 * @param bool $condition
 * @param callable(A): A $f
 * @return callable(A): A
 */
function unless(bool $condition, callable $f): \Closure
{
    return when(!$condition, $f);
}

/**
 * Apply a function and return its result. Alias for simple transformation in pipes.
 *
 * PHP 8.5 pipe usage:
 *   $result = 5 |> transform(fn($x) => $x * 2);
 *
 * @template A
 * @template B
 * @param callable(A): B $f
 * @return callable(A): B
 */
function transform(callable $f): \Closure
{
    return fn(mixed $value) => $f($value);
}

/**
 * Apply a function to the value, returning both the original and the result as a tuple.
 *
 * PHP 8.5 pipe usage:
 *   [$original, $doubled] = 5 |> fanout(fn($x) => $x * 2);
 *
 * @template A
 * @template B
 * @param callable(A): B $f
 * @return callable(A): array{A, B}
 */
function fanout(callable $f): \Closure
{
    return fn(mixed $value) => [$value, $f($value)];
}

/**
 * Swap the elements of a two-element array/tuple.
 *
 * @return callable(array{mixed, mixed}): array{mixed, mixed}
 */
function swap(): \Closure
{
    return fn(array $tuple) => [$tuple[1], $tuple[0]];
}

/**
 * Extract a field from an object or array key.
 *
 * PHP 8.5 pipe usage:
 *   $name = $user |> pick('name');
 *
 * @param string|int $key
 * @return callable(object|array): mixed
 */
function pick(string|int $key): \Closure
{
    return function (object|array $target) use ($key): mixed {
        if (is_array($target)) {
            return $target[$key];
        }

        return $target->{$key};
    };
}

/**
 * Apply multiple transformations in sequence (like a mini-pipe within a pipe step).
 *
 * PHP 8.5 pipe usage:
 *   $result = $value |> through(fn($x) => $x + 1, fn($x) => $x * 2);
 *
 * @param callable ...$fns
 * @return callable(mixed): mixed
 */
function through(callable ...$fns): \Closure
{
    return function (mixed $value) use ($fns): mixed {
        foreach ($fns as $fn) {
            $value = $fn($value);
        }

        return $value;
    };
}
