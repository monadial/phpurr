<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

use Phpurr\Cats\Core\Kind;

/**
 * Natural transformation F ~> G.
 * Transforms Kind<F, A> to Kind<G, A> for any A.
 *
 * @template F
 * @template G
 */
final class FunctionK
{
    /**
     * @var callable(Kind<F, mixed>): Kind<G, mixed>
     */
    private readonly mixed $transform;

    private function __construct(callable $transform)
    {
        $this->transform = $transform;
    }

    /**
     * Create a FunctionK from a callable.
     *
     * @template F2
     * @template G2
     * @param callable(Kind<F2, mixed>): Kind<G2, mixed> $f
     * @return FunctionK<F2, G2>
     */
    public static function of(callable $f): self
    {
        return new self($f);
    }

    /**
     * Apply this natural transformation to a value.
     *
     * @template A
     * @param Kind<F, A> $fa
     * @return Kind<G, A>
     */
    public function apply(Kind $fa): Kind
    {
        return ($this->transform)($fa);
    }

    /**
     * Compose with another FunctionK: G ~> H, producing F ~> H.
     *
     * @template H
     * @param FunctionK<G, H> $other
     * @return FunctionK<F, H>
     */
    public function andThen(FunctionK $other): self
    {
        return new self(fn(Kind $fa) => $other->apply($this->apply($fa)));
    }
}
