<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Monoid;

/**
 * @implements Monoid<int>
 */
final class IntProductMonoid implements Monoid
{
    public function combine(mixed $x, mixed $y): mixed
    {
        return $x * $y;
    }

    public function empty(): mixed
    {
        return 1;
    }

    public function combineAll(iterable $values): mixed
    {
        $result = $this->empty();
        foreach ($values as $value) {
            $result = $this->combine($result, $value);
        }
        return $result;
    }
}
