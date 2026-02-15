<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Valid case of Validated, representing a success value.
 *
 * @template E
 * @template A
 * @extends Validated<E, A>
 */
final class Valid extends Validated
{
    /**
     * @param A $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    public function match(callable $invalid, callable $valid): mixed
    {
        return $valid($this->value);
    }

    public function isValid(): bool
    {
        return true;
    }

    public function getOrElse(mixed $default): mixed
    {
        return $this->value;
    }

    public function toEither(): Either
    {
        return Either::right($this->value);
    }
}
