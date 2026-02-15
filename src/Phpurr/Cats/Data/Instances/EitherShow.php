<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Data\Either;

/**
 * Show instance for Either<E, A>.
 *
 * Renders "Left(value)" or "Right(value)" using inner Show instances.
 *
 * @template E
 * @template A
 * @implements Show<Either<E, A>>
 */
final class EitherShow implements Show
{
    /**
     * @param Show<E> $leftShow
     * @param Show<A> $rightShow
     */
    public function __construct(
        private readonly Show $leftShow,
        private readonly Show $rightShow,
    ) {
    }

    public function show(mixed $a): string
    {
        return $a->match(
            fn(mixed $e) => 'Left(' . $this->leftShow->show($e) . ')',
            fn(mixed $v) => 'Right(' . $this->rightShow->show($v) . ')',
        );
    }
}
