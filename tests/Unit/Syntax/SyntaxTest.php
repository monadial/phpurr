<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Bootstrap;
use Phpurr\Cats\Data\Option;

use function Phpurr\Cats\Syntax\map;
use function Phpurr\Cats\Syntax\flatMap;
use function Phpurr\Cats\Syntax\getOrElse;
use function Phpurr\Cats\Syntax\compose;
use function Phpurr\Cats\Syntax\pipe;
use function Phpurr\Cats\Syntax\identity;
use function Phpurr\Cats\Syntax\constant;
use function Phpurr\Cats\Syntax\foldLeft;

final class SyntaxTest extends TestCase
{
    protected function setUp(): void
    {
        Bootstrap::reset();
        Bootstrap::register();
    }

    public function testMapFreeFunction(): void
    {
        $result = map(fn(int $x) => $x * 2)(Option::some(21));
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testMapOnNone(): void
    {
        $result = map(fn(int $x) => $x * 2)(Option::none());
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testFlatMapFreeFunction(): void
    {
        $result = flatMap(fn(int $x) => Option::some($x * 2))(Option::some(21));
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testGetOrElseFreeFunction(): void
    {
        $this->assertSame(42, getOrElse(0)(Option::some(42)));
        $this->assertSame(0, getOrElse(0)(Option::none()));
    }

    public function testCompose(): void
    {
        $f = compose(fn(int $x) => $x + 1, fn(int $x) => $x * 2);
        $this->assertSame(6, $f(2)); // (2+1)*2 = 6
    }

    public function testPipe(): void
    {
        $result = pipe(
            5,
            fn(int $x) => $x + 1,
            fn(int $x) => $x * 2,
            fn(int $x) => $x - 3,
        );
        $this->assertSame(9, $result); // ((5+1)*2)-3 = 9
    }

    public function testIdentity(): void
    {
        $this->assertSame(42, identity(42));
        $this->assertSame('hello', identity('hello'));
    }

    public function testConstant(): void
    {
        $always42 = constant(42);
        $this->assertSame(42, $always42('anything'));
        $this->assertSame(42, $always42(null));
    }

    public function testFoldLeft(): void
    {
        $result = foldLeft(0, fn(int $acc, int $x) => $acc + $x)(Option::some(42));
        $this->assertSame(42, $result);
    }

    public function testPipeWithMonadicFunctions(): void
    {
        $result = pipe(
            Option::some(5),
            map(fn(int $x) => $x * 2),
            flatMap(fn(int $x) => $x > 5 ? Option::some($x) : Option::none()),
            getOrElse(0),
        );
        $this->assertSame(10, $result);
    }

    public function testPipeShortCircuits(): void
    {
        $result = pipe(
            Option::some(2),
            map(fn(int $x) => $x * 2),
            flatMap(fn(int $x) => $x > 5 ? Option::some($x) : Option::none()),
            getOrElse(0),
        );
        $this->assertSame(0, $result); // 2*2=4, 4>5 is false, None, getOrElse=0
    }
}
