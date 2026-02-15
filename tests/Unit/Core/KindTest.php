<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\Kind2;

final class KindTest extends TestCase
{
    public function testKindIsMarkerInterface(): void
    {
        $this->assertTrue(interface_exists(Kind::class));
        $ref = new \ReflectionClass(Kind::class);
        $this->assertTrue($ref->isInterface());
        $this->assertCount(0, $ref->getMethods());
    }

    public function testKind2ExtendsKind(): void
    {
        $ref = new \ReflectionClass(Kind2::class);
        $this->assertTrue($ref->isInterface());
        $this->assertTrue($ref->implementsInterface(Kind::class));
    }
}
