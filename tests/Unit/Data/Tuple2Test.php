<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Tuple2;

final class Tuple2Test extends TestCase
{
    // --- Creation ---

    public function testConstruction(): void
    {
        $tuple = new Tuple2(1, 'hello');
        $this->assertSame(1, $tuple->first);
        $this->assertSame('hello', $tuple->second);
    }

    public function testConstructionWithDifferentTypes(): void
    {
        $tuple = new Tuple2('key', [1, 2, 3]);
        $this->assertSame('key', $tuple->first);
        $this->assertSame([1, 2, 3], $tuple->second);
    }

    // --- Bimap ---

    public function testBimap(): void
    {
        $tuple = new Tuple2(1, 'hello');
        $result = $tuple->bimap(
            fn(int $x) => $x * 2,
            fn(string $s) => strtoupper($s),
        );
        $this->assertSame(2, $result->first);
        $this->assertSame('HELLO', $result->second);
    }

    public function testBimapPreservesOriginal(): void
    {
        $original = new Tuple2(1, 'hello');
        $original->bimap(fn($x) => $x * 2, fn($s) => strtoupper($s));
        $this->assertSame(1, $original->first);
        $this->assertSame('hello', $original->second);
    }

    // --- MapFirst ---

    public function testMapFirst(): void
    {
        $tuple = new Tuple2(1, 'hello');
        $result = $tuple->mapFirst(fn(int $x) => $x * 2);
        $this->assertSame(2, $result->first);
        $this->assertSame('hello', $result->second);
    }

    public function testMapFirstDoesNotAffectSecond(): void
    {
        $tuple = new Tuple2(5, 42);
        $result = $tuple->mapFirst(fn(int $x) => $x + 1);
        $this->assertSame(6, $result->first);
        $this->assertSame(42, $result->second);
    }

    // --- MapSecond ---

    public function testMapSecond(): void
    {
        $tuple = new Tuple2(1, 'hello');
        $result = $tuple->mapSecond(fn(string $s) => strtoupper($s));
        $this->assertSame(1, $result->first);
        $this->assertSame('HELLO', $result->second);
    }

    public function testMapSecondDoesNotAffectFirst(): void
    {
        $tuple = new Tuple2(42, 5);
        $result = $tuple->mapSecond(fn(int $x) => $x * 10);
        $this->assertSame(42, $result->first);
        $this->assertSame(50, $result->second);
    }

    // --- Swap ---

    public function testSwap(): void
    {
        $tuple = new Tuple2(1, 'hello');
        $result = $tuple->swap();
        $this->assertSame('hello', $result->first);
        $this->assertSame(1, $result->second);
    }

    public function testSwapTwiceIsIdentity(): void
    {
        $tuple = new Tuple2(42, 'world');
        $result = $tuple->swap()->swap();
        $this->assertSame(42, $result->first);
        $this->assertSame('world', $result->second);
    }

    // --- Readonly ---

    public function testReadonlyProperties(): void
    {
        $tuple = new Tuple2(1, 2);
        $ref = new \ReflectionProperty(Tuple2::class, 'first');
        $this->assertTrue($ref->isReadOnly());
        $ref2 = new \ReflectionProperty(Tuple2::class, 'second');
        $this->assertTrue($ref2->isReadOnly());
    }

    // --- Edge cases ---

    public function testNullValues(): void
    {
        $tuple = new Tuple2(null, null);
        $this->assertNull($tuple->first);
        $this->assertNull($tuple->second);
    }

    public function testBimapChangesTypes(): void
    {
        $tuple = new Tuple2(42, 'hello');
        $result = $tuple->bimap(
            fn(int $x) => (string)$x,
            fn(string $s) => strlen($s),
        );
        $this->assertSame('42', $result->first);
        $this->assertSame(5, $result->second);
    }
}
