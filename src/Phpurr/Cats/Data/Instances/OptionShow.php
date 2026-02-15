<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data\Instances;

use Phpurr\Cats\Kernel\Show;
use Phpurr\Cats\Data\Option;

/**
 * Show instance for Option<A>.
 *
 * @template A
 * @implements Show<Option<A>>
 */
final class OptionShow implements Show
{
    /**
     * @param Show<A> $innerShow
     */
    public function __construct(
        private readonly Show $innerShow,
    ) {
    }

    public function show(mixed $a): string
    {
        return $a->match(
            some: fn(mixed $value) => 'Some(' . $this->innerShow->show($value) . ')',
            none: fn() => 'None',
        );
    }
}
