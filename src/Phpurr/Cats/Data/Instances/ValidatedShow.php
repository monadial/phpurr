<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Data\Validated;

/**
 * Show instance for Validated<E, A>.
 *
 * Renders "Valid(value)" or "Invalid(error)" using inner Show instances.
 *
 * @template E
 * @template A
 * @implements Show<Validated<E, A>>
 */
final class ValidatedShow implements Show
{
    /**
     * @param Show<E> $errorShow
     * @param Show<A> $validShow
     */
    public function __construct(
        private readonly Show $errorShow,
        private readonly Show $validShow,
    ) {
    }

    public function show(mixed $a): string
    {
        return $a->match(
            fn(mixed $e) => 'Invalid(' . $this->errorShow->show($e) . ')',
            fn(mixed $v) => 'Valid(' . $this->validShow->show($v) . ')',
        );
    }
}
