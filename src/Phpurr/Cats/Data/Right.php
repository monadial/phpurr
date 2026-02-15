<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Right case of Either, representing a success value.
 *
 * @template E
 * @template A
 * @extends Either<E, A>
 */
final class Right extends Either
{
    /**
     * @param A $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    public function match(callable $left, callable $right): mixed
    {
        return $right($this->value);
    }

    public function isRight(): bool
    {
        return true;
    }

    public function getOrElse(mixed $default): mixed
    {
        return $this->value;
    }

    public function swap(): Either
    {
        return Either::left($this->value);
    }
}
