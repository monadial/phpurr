<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Registry\Fixtures;

use Phpurr\Cats\Core\Instance;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Semigroup;
use Phpurr\Cats\Kernel\Show;

/**
 * Self-instance fixture: Money IS its own Eq and Semigroup instance.
 */
#[Instance(Eq::class)]
#[Instance(Semigroup::class)]
#[Instance(Show::class)]
final readonly class Money implements Eq, Semigroup, Show
{
    public function __construct(
        public int $cents,
        public string $currency,
    ) {
    }

    public function eqv(mixed $x, mixed $y): bool
    {
        return $x->cents === $y->cents && $x->currency === $y->currency;
    }

    public function neqv(mixed $x, mixed $y): bool
    {
        return !$this->eqv($x, $y);
    }

    public function combine(mixed $x, mixed $y): mixed
    {
        return new self($x->cents + $y->cents, $x->currency);
    }

    public function show(mixed $a): string
    {
        return sprintf('%s %d', $a->currency, $a->cents);
    }
}
