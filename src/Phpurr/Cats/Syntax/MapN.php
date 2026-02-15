<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Apply;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Combine two Kind values using an applicative functor.
 *
 * @param Kind $fa
 * @param Kind $fb
 * @param callable $f
 * @return Kind
 */
function map2(Kind $fa, Kind $fb, callable $f): Kind
{
    $brand = brandOf($fa);
    /** @var Apply $apply */
    $apply = TypeclassRegistry::global()->resolve($brand, Apply::class);
    return $apply->map2($fa, $fb, $f);
}

/**
 * Combine three Kind values using an applicative functor.
 *
 * @param Kind $fa
 * @param Kind $fb
 * @param Kind $fc
 * @param callable $f
 * @return Kind
 */
function map3(Kind $fa, Kind $fb, Kind $fc, callable $f): Kind
{
    $brand = brandOf($fa);
    /** @var Apply $apply */
    $apply = TypeclassRegistry::global()->resolve($brand, Apply::class);
    $partial = $apply->map2($fa, $fb, fn(mixed $a, mixed $b) => fn(mixed $c) => $f($a, $b, $c));
    return $apply->ap($partial, $fc);
}
