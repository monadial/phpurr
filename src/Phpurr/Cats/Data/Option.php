<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Option represents an optional value: Some(value) or None.
 *
 * @template A
 * @implements Kind<OptionKind, A>
 */
abstract class Option implements Kind, BrandAware
{
    /**
     * @return class-string The brand class for Option.
     */
    public static function brand(): string
    {
        return OptionKind::class;
    }

    /**
     * @template B
     * @param B $value
     * @return Option<B>
     */
    public static function some(mixed $value): self
    {
        return new Some($value);
    }

    /**
     * @return Option<never>
     */
    public static function none(): self
    {
        return None::instance();
    }

    /**
     * Create Option from a nullable value.
     *
     * @template B
     * @param B|null $value
     * @return Option<B>
     */
    public static function fromNullable(mixed $value): self
    {
        return $value === null ? self::none() : self::some($value);
    }

    /**
     * Exhaustive pattern match.
     *
     * @template B
     * @param callable(A): B $some
     * @param callable(): B $none
     * @return B
     */
    abstract public function match(callable $some, callable $none): mixed;

    /**
     * @return bool
     */
    abstract public function isDefined(): bool;

    /**
     * @return bool
     */
    public function isEmpty(): bool
    {
        return !$this->isDefined();
    }

    /**
     * @param A $default
     * @return A
     */
    abstract public function getOrElse(mixed $default): mixed;

    /**
     * @param callable(): Option<A> $alternative
     * @return Option<A>
     */
    abstract public function orElse(callable $alternative): self;

    /**
     * @return A|null
     */
    abstract public function getOrNull(): mixed;

    /**
     * Safe downcast from Kind<OptionKind, A> to Option<A>.
     *
     * @template B
     * @param Kind<OptionKind, B> $kind
     * @return Option<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
