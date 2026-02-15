<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Kernel;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Kernel\Instances\IntSumMonoid;
use Phpurr\Cats\Kernel\Instances\IntProductMonoid;
use Phpurr\Cats\Kernel\Instances\StringMonoid;
use Phpurr\Cats\Kernel\Instances\ArrayMonoid;

final class SemigroupMonoidTest extends TestCase
{
    public function testIntSumCombine(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(5, $m->combine(2, 3));
    }

    public function testIntSumEmpty(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(0, $m->empty());
    }

    public function testIntSumAssociativity(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(
            $m->combine($m->combine(1, 2), 3),
            $m->combine(1, $m->combine(2, 3)),
        );
    }

    public function testIntSumIdentity(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(5, $m->combine(5, $m->empty()));
        $this->assertSame(5, $m->combine($m->empty(), 5));
    }

    public function testIntProductCombine(): void
    {
        $m = new IntProductMonoid();
        $this->assertSame(6, $m->combine(2, 3));
        $this->assertSame(1, $m->empty());
    }

    public function testStringMonoid(): void
    {
        $m = new StringMonoid();
        $this->assertSame('helloworld', $m->combine('hello', 'world'));
        $this->assertSame('', $m->empty());
    }

    public function testArrayMonoid(): void
    {
        $m = new ArrayMonoid();
        $this->assertSame([1, 2, 3, 4], $m->combine([1, 2], [3, 4]));
        $this->assertSame([], $m->empty());
    }

    public function testCombineAll(): void
    {
        $m = new IntSumMonoid();
        $this->assertSame(10, $m->combineAll([1, 2, 3, 4]));
        $this->assertSame(0, $m->combineAll([]));
    }
}
