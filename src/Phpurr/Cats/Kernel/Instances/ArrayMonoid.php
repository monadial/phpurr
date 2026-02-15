<?php

declare(strict_types=1);

namespace Phpurr\Cats\Kernel\Instances;

use Phpurr\Cats\Kernel\Monoid;

/**
 * @implements Monoid<array>
 */
final class ArrayMonoid implements Monoid
{
    public function combine(mixed $x, mixed $y): mixed
    {
        return array_merge($x, $y);
    }

    public function empty(): mixed
    {
        return [];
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
