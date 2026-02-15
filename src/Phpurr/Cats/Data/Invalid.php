<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * The Invalid case of Validated, representing accumulated errors.
 *
 * @template E
 * @template A
 * @extends Validated<E, A>
 */
final class Invalid extends Validated
{
    /**
     * @param E $error
     */
    public function __construct(
        public readonly mixed $error,
    ) {
    }

    public function match(callable $invalid, callable $valid): mixed
    {
        return $invalid($this->error);
    }

    public function isValid(): bool
    {
        return false;
    }

    public function getOrElse(mixed $default): mixed
    {
        return $default;
    }

    public function toEither(): Either
    {
        return Either::left($this->error);
    }
}
