<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Generator-based monadic do-notation.
 *
 * Usage:
 *   $result = monadDo(function () {
 *       $a = yield Option::some(1);
 *       $b = yield Option::some(2);
 *       return $a + $b;
 *   });
 *   // $result is Option<int> = Some(3)
 *
 * @param callable(): \Generator $body
 * @return Kind
 */
function monadDo(callable $body): Kind
{
    $generator = $body();

    if (!$generator->valid()) {
        throw new \LogicException('monadDo body must yield at least one monadic value');
    }

    $firstKind = $generator->current();
    $brand = brandOf($firstKind);
    /** @var Monad $monad */
    $monad = TypeclassRegistry::global()->resolve($brand, Monad::class);

    return doStep($generator, $firstKind, $monad);
}

/**
 * Recursively step through the generator, chaining monadic binds.
 *
 * @internal
 * @param \Generator $gen
 * @param Kind $current
 * @param Monad $monad
 * @return Kind
 */
function doStep(\Generator $gen, Kind $current, Monad $monad): Kind
{
    return $monad->flatMap($current, function (mixed $value) use ($gen, $monad): Kind {
        $gen->send($value);

        if (!$gen->valid()) {
            return $monad->pure($gen->getReturn());
        }

        return doStep($gen, $gen->current(), $monad);
    });
}
