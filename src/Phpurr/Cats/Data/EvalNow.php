<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * Eager Eval — value is already computed.
 *
 * @template A
 * @extends Eval_<A>
 */
final class EvalNow extends Eval_
{
    /**
     * @param A $rawValue
     */
    public function __construct(
        public readonly mixed $rawValue,
    ) {
    }

    public function value(): mixed
    {
        return $this->rawValue;
    }
}
