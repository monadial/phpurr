<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Reader<R, A> = Kleisli<IdKind, R, A>
 *
 * A Reader is a function from an environment R to a value A,
 * implemented as a Kleisli arrow over the Id monad.
 *
 * Reader is a thin convenience layer: it wraps callables as
 * fn($r) => Id::of($f($r)), so you don't have to wrap in Id manually.
 *
 * Usage:
 *   $reader = Reader::of(fn(Config $c) => $c->dbHost);
 *   $result = Id::fix($reader->run($config))->value;
 *
 * For Monad operations, use KleisliInstances with IdInstances:
 *   $instances = new KleisliInstances(new IdInstances());
 *   $mapped = $instances->map($reader, fn($host) => "jdbc://{$host}");
 *
 * @template R  The environment type
 * @template A  The result type
 */
final class Reader
{
    /**
     * Reader is a static factory; not instantiable.
     */
    private function __construct()
    {
    }

    /**
     * Create a Reader from a pure function R => A.
     *
     * The function is automatically wrapped to return Id<A>.
     *
     * @template R2
     * @template A2
     * @param callable(R2): A2 $f
     * @return Kleisli<IdKind, R2, A2>
     */
    public static function of(callable $f): Kleisli
    {
        return Kleisli::of(fn(mixed $r) => Id::of($f($r)));
    }

    /**
     * The identity Reader: returns the environment as-is.
     *
     * Equivalent to Reader::of(fn($r) => $r).
     *
     * @template R2
     * @return Kleisli<IdKind, R2, R2>
     */
    public static function ask(): Kleisli
    {
        return Kleisli::of(fn(mixed $r) => Id::of($r));
    }

    /**
     * Lift a pure value into a Reader that ignores the environment.
     *
     * @template A2
     * @param A2 $a
     * @return Kleisli<IdKind, mixed, A2>
     */
    public static function pure(mixed $a): Kleisli
    {
        return Kleisli::of(fn(mixed $_) => Id::of($a));
    }
}
