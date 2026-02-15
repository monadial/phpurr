<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Left case of Either, representing an error value.
 *
 * @template E
 * @template A
 * @extends Either<E, A>
 */
final class Left extends Either
{
    /**
     * @param E $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    public function match(callable $left, callable $right): mixed
    {
        return $left($this->value);
    }

    public function isRight(): bool
    {
        return false;
    }

    public function getOrElse(mixed $default): mixed
    {
        return $default;
    }

    public function swap(): Either
    {
        return Either::right($this->value);
    }
}
