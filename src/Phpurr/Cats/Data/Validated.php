<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;
use Phpurr\Cats\Core\BrandAware;

/**
 * Validated represents either a valid value or accumulated errors.
 * Unlike Either, Validated is Applicative but NOT Monad — errors accumulate.
 *
 * @template E The error type
 * @template A The valid type
 * @implements Kind2<ValidatedKind, E, A>
 */
abstract class Validated implements Kind2, BrandAware
{
    /**
     * @return class-string The brand class for Validated.
     */
    public static function brand(): string
    {
        return ValidatedKind::class;
    }

    /**
     * @template B
     * @param B $value
     * @return Validated<never, B>
     */
    public static function valid(mixed $value): self
    {
        return new Valid($value);
    }

    /**
     * @template F
     * @param F $error
     * @return Validated<F, never>
     */
    public static function invalid(mixed $error): self
    {
        return new Invalid($error);
    }

    /**
     * Exhaustive pattern match.
     *
     * @template B
     * @param callable(E): B $invalid
     * @param callable(A): B $valid
     * @return B
     */
    abstract public function match(callable $invalid, callable $valid): mixed;

    /**
     * @return bool
     */
    abstract public function isValid(): bool;

    /**
     * @return bool
     */
    public function isInvalid(): bool
    {
        return !$this->isValid();
    }

    /**
     * @param A $default
     * @return A
     */
    abstract public function getOrElse(mixed $default): mixed;

    /**
     * Convert to Either.
     *
     * @return Either<E, A>
     */
    abstract public function toEither(): Either;

    /**
     * Safe downcast from Kind<Kind<ValidatedKind, E>, A> to Validated<E, A>.
     *
     * @template F
     * @template B
     * @param Kind<Kind<ValidatedKind, F>, B> $kind
     * @return Validated<F, B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
