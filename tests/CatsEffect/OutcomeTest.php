<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\Outcome;
use Phpurr\CatsEffect\Succeeded;
use Phpurr\CatsEffect\Errored;
use Phpurr\CatsEffect\CanceledOutcome;

final class OutcomeTest extends TestCase
{
    public function testSucceeded(): void
    {
        $outcome = Outcome::succeeded(IO::pure(42));
        $this->assertInstanceOf(Succeeded::class, $outcome);
        $this->assertTrue($outcome->isSucceeded());
        $this->assertFalse($outcome->isErrored());
        $this->assertFalse($outcome->isCanceled());
    }

    public function testErrored(): void
    {
        $outcome = Outcome::errored(new \RuntimeException('fail'));
        $this->assertInstanceOf(Errored::class, $outcome);
        $this->assertTrue($outcome->isErrored());
        $this->assertFalse($outcome->isSucceeded());
    }

    public function testCanceled(): void
    {
        $outcome = Outcome::canceled();
        $this->assertInstanceOf(CanceledOutcome::class, $outcome);
        $this->assertTrue($outcome->isCanceled());
        $this->assertFalse($outcome->isSucceeded());
    }

    public function testMatch(): void
    {
        $s = Outcome::succeeded(IO::pure(42));
        $this->assertSame('ok', $s->match(
            fn($io) => 'ok',
            fn($e) => 'err',
            fn() => 'cancel',
        ));

        $e = Outcome::errored(new \RuntimeException('x'));
        $this->assertSame('err', $e->match(
            fn($io) => 'ok',
            fn($e) => 'err',
            fn() => 'cancel',
        ));

        $c = Outcome::canceled();
        $this->assertSame('cancel', $c->match(
            fn($io) => 'ok',
            fn($e) => 'err',
            fn() => 'cancel',
        ));
    }

    public function testSucceededValue(): void
    {
        $io = IO::pure(42);
        $outcome = Outcome::succeeded($io);
        /** @var Succeeded $outcome */
        $this->assertSame($io, $outcome->value);
    }

    public function testErroredError(): void
    {
        $err = new \RuntimeException('boom');
        $outcome = Outcome::errored($err);
        /** @var Errored $outcome */
        $this->assertSame($err, $outcome->error);
    }
}
