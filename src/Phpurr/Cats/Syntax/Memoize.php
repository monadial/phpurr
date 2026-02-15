<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

/**
 * Memoize a callable. Uses WeakMap for object args, array cache for scalars.
 *
 * @template A
 * @template B
 * @param callable(A): B $f
 * @return callable(A): B
 */
function memoize(callable $f): \Closure
{
    $objectCache = new \WeakMap();
    $scalarCache = [];

    return function (mixed $arg) use ($f, $objectCache, &$scalarCache): mixed {
        if (is_object($arg)) {
            if (!isset($objectCache[$arg])) {
                $objectCache[$arg] = $f($arg);
            }
            return $objectCache[$arg];
        }

        $key = serialize($arg);
        if (!array_key_exists($key, $scalarCache)) {
            $scalarCache[$key] = $f($arg);
        }
        return $scalarCache[$key];
    };
}
