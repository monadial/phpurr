<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Core\Kind;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOKind;

final class IOTest extends TestCase
{
    // --- Pure ---

    public function testPure(): void
    {
        $io = IO::pure(42);
        $this->assertSame(42, $io->unsafeRunSync());
    }

    public function testPureString(): void
    {
        $this->assertSame('hello', IO::pure('hello')->unsafeRunSync());
    }

    public function testPureNull(): void
    {
        $this->assertNull(IO::pure(null)->unsafeRunSync());
    }

    // --- Error ---

    public function testRaiseError(): void
    {
        $io = IO::raiseError(new \RuntimeException('boom'));
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('boom');
        $io->unsafeRunSync();
    }

    // --- Kind / Brand ---

    public function testImplementsKind(): void
    {
        $this->assertInstanceOf(Kind::class, IO::pure(42));
    }

    public function testBrand(): void
    {
        $this->assertSame(IOKind::class, IO::brand());
    }

    public function testFix(): void
    {
        $io = IO::pure(42);
        $fixed = IO::fix($io);
        $this->assertSame(42, $fixed->unsafeRunSync());
    }
}
