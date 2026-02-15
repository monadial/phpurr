<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

/**
 * Compose two functions: (f, g) => x => g(f(x))
 * f runs first, then g.
 *
 * @template A
 * @template B
 * @template C
 * @param callable(A): B $f
 * @param callable(B): C $g
 * @return callable(A): C
 */
function compose(callable $f, callable $g): \Closure
{
    return fn(mixed $x) => $g($f($x));
}

/**
 * Pipe a value through functions: pipe($x, $f, $g) === $g($f($x))
 *
 * @param mixed $value
 * @param callable ...$fns
 * @return mixed
 */
function pipe(mixed $value, callable ...$fns): mixed
{
    foreach ($fns as $fn) {
        $value = $fn($value);
    }
    return $value;
}

/**
 * Identity function.
 *
 * @template A
 * @param A $a
 * @return A
 */
function identity(mixed $a): mixed
{
    return $a;
}

/**
 * Constant function -- ignores its argument and returns the captured value.
 *
 * @template A
 * @param A $a
 * @return callable(mixed): A
 */
function constant(mixed $a): \Closure
{
    return fn(mixed $_) => $a;
}
