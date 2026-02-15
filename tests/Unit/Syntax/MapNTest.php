<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Syntax;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Bootstrap;
use Phpurr\Cats\Data\Option;
use Phpurr\Cats\Data\Validated;
use Phpurr\Cats\Data\Instances\ValidatedInstances;
use Phpurr\Cats\Kernel\Instances\StringMonoid;
use Phpurr\Cats\Registry\TypeclassRegistry;
use Phpurr\Cats\Core\Apply;

use function Phpurr\Cats\Syntax\map2;
use function Phpurr\Cats\Syntax\map3;

final class MapNTest extends TestCase
{
    protected function setUp(): void
    {
        Bootstrap::reset();
        Bootstrap::register();
    }

    public function testMap2Option(): void
    {
        $result = map2(
            Option::some(10),
            Option::some(32),
            fn(int $a, int $b) => $a + $b,
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }

    public function testMap2OptionNone(): void
    {
        $result = map2(
            Option::some(10),
            Option::none(),
            fn(int $a, int $b) => $a + $b,
        );
        $this->assertTrue(Option::fix($result)->isEmpty());
    }

    public function testMap3Option(): void
    {
        $result = map3(
            Option::some(10),
            Option::some(20),
            Option::some(12),
            fn(int $a, int $b, int $c) => $a + $b + $c,
        );
        $this->assertSame(42, Option::fix($result)->getOrElse(0));
    }
}
