<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Bootstrap;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Either;

use function Phpurr\Cats\Syntax\monadDo;

final class DoNotationTest extends TestCase
{
    protected function setUp(): void
    {
        Bootstrap::reset();
        Bootstrap::register();
    }

    public function testDoNotationHappyPath(): void
    {
        $result = monadDo(function () {
            $a = yield Option::some(1);
            $b = yield Option::some(2);
            return $a + $b;
        });

        $this->assertSame(3, Option::fix($result)->getOrElse(0));
    }

    public function testDoNotationShortCircuitsOnNone(): void
    {
        $result = monadDo(function () {
            $a = yield Option::some(1);
            $b = yield Option::none();
            return $a + $b;
        });

        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testDoNotationMultipleYields(): void
    {
        $result = monadDo(function () {
            $x = yield Option::some(10);
            $y = yield Option::some(20);
            $z = yield Option::some(30);
            return $x + $y + $z;
        });

        $this->assertSame(60, Option::fix($result)->getOrElse(0));
    }

    public function testDoNotationWithEither(): void
    {
        $result = monadDo(function () {
            $a = yield Either::right(10);
            $b = yield Either::right(20);
            return $a + $b;
        });

        $this->assertSame(30, Either::fix($result)->getOrElse(0));
    }

    public function testDoNotationEitherShortCircuitsOnLeft(): void
    {
        $result = monadDo(function () {
            $a = yield Either::right(10);
            $b = yield Either::left('error');
            return $a + $b;
        });

        $this->assertTrue(Either::fix($result)->isLeft());
    }
}
