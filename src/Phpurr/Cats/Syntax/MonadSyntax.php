<?php

declare(strict_types=1);

namespace Phpurr\Cats\Syntax;

use Phpurr\Cats\Core\FlatMap;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Monad;
use Phpurr\Cats\Core\MonadError;
use Phpurr\Cats\Registry\TypeclassRegistry;

/**
 * Monadic bind (>>=). Chain computations that produce effects.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(5) |> flatMap(fn($x) => Option::some($x * 2));
 *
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
 * Extract a value or return a default.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(42) |> getOrElse(0);
 *
 * @template A
 * @param A $default
 * @return callable(Kind): A
 */
function getOrElse(mixed $default): \Closure
{
    return function (Kind $fa) use ($default): mixed {
        if (method_exists($fa, 'getOrElse')) {
            return $fa->getOrElse($default);
        }

        throw new \RuntimeException('getOrElse not supported for ' . get_class($fa));
    };
}

/**
 * Flatten a nested monad: Kind<F, Kind<F, A>> => Kind<F, A>.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(Option::some(42)) |> flatten_();
 *
 * @return callable(Kind): Kind
 */
function flatten_(): \Closure
{
    return function (Kind $ffa): Kind {
        $brand = brandOf($ffa);
        /** @var FlatMap $flatMap */
        $flatMap = TypeclassRegistry::global()->resolve($brand, FlatMap::class);

        return $flatMap->flatten($ffa);
    };
}

/**
 * Filter values using a predicate. Works with Option (None if predicate fails).
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(5) |> filter_(fn($x) => $x > 3);
 *
 * @param callable(mixed): bool $predicate
 * @return callable(Kind): Kind
 */
function filter_(callable $predicate): \Closure
{
    return function (Kind $fa) use ($predicate): Kind {
        $brand = brandOf($fa);
        $registry = TypeclassRegistry::global();
        /** @var FlatMap $flatMap */
        $flatMap = $registry->resolve($brand, FlatMap::class);

        return $flatMap->flatMap($fa, function (mixed $a) use ($predicate, $brand, $registry): Kind {
            if ($predicate($a)) {
                /** @var Monad $monad */
                $monad = $registry->resolve($brand, Monad::class);

                return $monad->pure($a);
            }

            // Try MonadError (raiseError) first, then MonoidK (emptyK)
            try {
                /** @var MonadError $me */
                $me = $registry->resolve($brand, MonadError::class);

                return $me->raiseError(null);
            } catch (\Phpurr\Cats\Registry\TypeclassNotFound) {
                // fall through
            }

            try {
                /** @var \Phpurr\Cats\Core\MonoidK $mk */
                $mk = $registry->resolve($brand, \Phpurr\Cats\Core\MonoidK::class);

                return $mk->emptyK();
            } catch (\Phpurr\Cats\Registry\TypeclassNotFound) {
                throw new \RuntimeException('filter_ requires MonadError or MonoidK for ' . $brand);
            }
        });
    };
}

/**
 * Recover from errors by providing a handler function.
 *
 * PHP 8.5 pipe usage:
 *   $result = Either::left('err') |> recover(fn($e) => Either::right('default'));
 *
 * @param callable(mixed): Kind $handler
 * @return callable(Kind): Kind
 */
function recover(callable $handler): \Closure
{
    return function (Kind $fa) use ($handler): Kind {
        $brand = brandOf($fa);
        /** @var MonadError $me */
        $me = TypeclassRegistry::global()->resolve($brand, MonadError::class);

        return $me->handleErrorWith($fa, $handler);
    };
}

/**
 * Ensure a predicate holds, raising an error if it doesn't.
 *
 * PHP 8.5 pipe usage:
 *   $result = Either::right(5) |> ensure_('too small', fn($x) => $x > 10);
 *
 * @param mixed $error The error to raise if predicate fails
 * @param callable(mixed): bool $predicate
 * @return callable(Kind): Kind
 */
function ensure_(mixed $error, callable $predicate): \Closure
{
    return function (Kind $fa) use ($error, $predicate): Kind {
        $brand = brandOf($fa);
        /** @var MonadError $me */
        $me = TypeclassRegistry::global()->resolve($brand, MonadError::class);

        return $me->ensure($fa, $error, $predicate);
    };
}

/**
 * Wrap the result in an Either (Right for success, Left for error).
 *
 * PHP 8.5 pipe usage:
 *   $result = Either::right(42) |> attempt_();
 *
 * @return callable(Kind): Kind
 */
function attempt_(): \Closure
{
    return function (Kind $fa): Kind {
        $brand = brandOf($fa);
        /** @var MonadError $me */
        $me = TypeclassRegistry::global()->resolve($brand, MonadError::class);

        return $me->attempt($fa);
    };
}

/**
 * Pattern match on Option/Either with two branches.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::some(42) |> fold_(fn() => 'none', fn($x) => "got $x");
 *
 * @param callable $onEmpty Handler for empty/left/invalid case
 * @param callable $onValue Handler for present/right/valid case
 * @return callable(Kind): mixed
 */
function fold_(callable $onEmpty, callable $onValue): \Closure
{
    return function (Kind $fa) use ($onEmpty, $onValue): mixed {
        if (method_exists($fa, 'match')) {
            return $fa->match($onValue, $onEmpty);
        }

        throw new \RuntimeException('fold_ not supported for ' . get_class($fa));
    };
}

/**
 * Provide a fallback using a lazy alternative.
 *
 * PHP 8.5 pipe usage:
 *   $result = Option::none() |> orElse_(fn() => Option::some(42));
 *
 * @param callable(): Kind $alternative
 * @return callable(Kind): Kind
 */
function orElse_(callable $alternative): \Closure
{
    return function (Kind $fa) use ($alternative): Kind {
        if (method_exists($fa, 'orElse')) {
            return $fa->orElse($alternative);
        }

        // Fallback: try SemigroupK combineK
        $brand = brandOf($fa);
        $registry = TypeclassRegistry::global();
        if ($registry->has($brand, \Phpurr\Cats\Core\SemigroupK::class)) {
            /** @var \Phpurr\Cats\Core\SemigroupK $sk */
            $sk = $registry->resolve($brand, \Phpurr\Cats\Core\SemigroupK::class);

            return $sk->combineK($fa, $alternative());
        }

        throw new \RuntimeException('orElse_ not supported for ' . get_class($fa));
    };
}
