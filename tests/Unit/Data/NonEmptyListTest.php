<?php

declare(strict_types=1);

namespace Phpurr\Cats\Tests\Unit\Data;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Data\NonEmptyList;
use Phpurr\Cats\Data\NonEmptyListKind;

final class NonEmptyListTest extends TestCase
{
    // --- Creation ---

    public function testOfSingleElement(): void
    {
        $nel = NonEmptyList::of(42);
        $this->assertSame(42, $nel->head());
        $this->assertSame([], $nel->tail());
    }

    public function testOfMultipleElements(): void
    {
        $nel = NonEmptyList::of(1, 2, 3);
        $this->assertSame(1, $nel->head());
        $this->assertSame([2, 3], $nel->tail());
    }

    public function testFromHeadTail(): void
    {
        $nel = NonEmptyList::fromHeadTail(1, [2, 3]);
        $this->assertSame(1, $nel->head());
        $this->assertSame([2, 3], $nel->tail());
    }

    public function testFromArrayNonEmpty(): void
    {
        $nel = NonEmptyList::fromArray([1, 2, 3]);
        $this->assertNotNull($nel);
        $this->assertSame([1, 2, 3], $nel->toArray());
    }

    public function testFromArrayEmpty(): void
    {
        $nel = NonEmptyList::fromArray([]);
        $this->assertNull($nel);
    }

    // --- Kind ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, NonEmptyList::of(42));
    }

    // --- Accessors ---

    public function testHead(): void
    {
        $this->assertSame(1, NonEmptyList::of(1, 2, 3)->head());
    }

    public function testTail(): void
    {
        $this->assertSame([2, 3], NonEmptyList::of(1, 2, 3)->tail());
    }

    public function testTailEmpty(): void
    {
        $this->assertSame([], NonEmptyList::of(42)->tail());
    }

    public function testToArray(): void
    {
        $this->assertSame([1, 2, 3], NonEmptyList::of(1, 2, 3)->toArray());
    }

    public function testToArraySingle(): void
    {
        $this->assertSame([42], NonEmptyList::of(42)->toArray());
    }

    // --- Operations ---

    public function testPrepend(): void
    {
        $nel = NonEmptyList::of(2, 3)->prepend(1);
        $this->assertSame([1, 2, 3], $nel->toArray());
    }

    public function testAppend(): void
    {
        $nel = NonEmptyList::of(1, 2)->append(3);
        $this->assertSame([1, 2, 3], $nel->toArray());
    }

    public function testConcat(): void
    {
        $a = NonEmptyList::of(1, 2);
        $b = NonEmptyList::of(3, 4);
        $this->assertSame([1, 2, 3, 4], $a->concat($b)->toArray());
    }

    public function testCount(): void
    {
        $this->assertSame(1, NonEmptyList::of(42)->count());
        $this->assertSame(3, NonEmptyList::of(1, 2, 3)->count());
    }

    // --- Fix ---

    public function testFix(): void
    {
        /** @var Kind<NonEmptyListKind, int> $kind */
        $kind = NonEmptyList::of(42);
        $nel = NonEmptyList::fix($kind);
        $this->assertInstanceOf(NonEmptyList::class, $nel);
        $this->assertSame(42, $nel->head());
    }
}
