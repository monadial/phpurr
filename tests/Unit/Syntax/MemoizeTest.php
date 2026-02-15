<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;

use function Phpurr\Cats\Syntax\memoize;

final class MemoizeTest extends TestCase
{
    public function testMemoizesCalls(): void
    {
        $count = 0;
        $f = memoize(function (int $x) use (&$count) {
            $count++;
            return $x * 2;
        });

        $this->assertSame(42, $f(21));
        $this->assertSame(42, $f(21));
        $this->assertSame(1, $count); // only called once
    }

    public function testDifferentArgsDifferentResults(): void
    {
        $f = memoize(fn(int $x) => $x * 2);
        $this->assertSame(42, $f(21));
        $this->assertSame(20, $f(10));
    }

    public function testMemoizesObjectArgs(): void
    {
        $count = 0;
        $f = memoize(function (object $obj) use (&$count) {
            $count++;
            return $obj->value ?? 0;
        });

        $obj = new \stdClass();
        $obj->value = 42;

        $this->assertSame(42, $f($obj));
        $this->assertSame(42, $f($obj));
        $this->assertSame(1, $count);
    }
}
