<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * Id is the identity type -- wraps a value with no additional context.
 * Useful as a trivial monad/comonad and as a base for type aliases (Reader = Kleisli<Id, R, A>).
 *
 * @template A
 * @implements Kind<IdKind, A>
 */
final class Id implements Kind, BrandAware
{
    /**
     * @return class-string The brand class for Id.
     */
    public static function brand(): string
    {
        return IdKind::class;
    }

    /**
     * @param A $value
     */
    public function __construct(
        public readonly mixed $value,
    ) {
    }

    /**
     * @template B
     * @param B $value
     * @return Id<B>
     */
    public static function of(mixed $value): self
    {
        return new self($value);
    }

    /**
     * @return A
     */
    public function extract(): mixed
    {
        return $this->value;
    }

    /**
     * Safe downcast from Kind<IdKind, A> to Id<A>.
     *
     * @template B
     * @param Kind<IdKind, B> $kind
     * @return Id<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
