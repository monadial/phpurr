<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect\Tests;

use PHPUnit\Framework\TestCase;
use Phpurr\Cats\Data\Either;
use Phpurr\CatsEffect\IO;
use Phpurr\CatsEffect\IOFiber;
use Phpurr\CatsEffect\Outcome;
use Phpurr\CatsEffect\Runtime\FiberRuntime;

final class RaceTest extends TestCase
{
    private FiberRuntime $runtime;

    protected function setUp(): void
    {
        $this->runtime = new FiberRuntime();
    }

    // --- racePair ---

    public function testRacePairLeftWins(): void
    {
        $left = IO::pure('left');
        $right = IO::sleep(1.0)->map(fn() => 'right');

        $io = IO::racePair($left, $right)->map(function (Either $result) {
            return $result->match(
                fn(array $pair) => 'left:' . $pair[0], // Left won
                fn(array $pair) => 'right:' . $pair[1], // Right won
            );
        });

        $this->assertSame('left:left', $this->runtime->unsafeRunSync($io));
    }

    public function testRacePairRightWins(): void
    {
        $left = IO::sleep(1.0)->map(fn() => 'left');
        $right = IO::pure('right');

        $io = IO::racePair($left, $right)->map(function (Either $result) {
            return $result->match(
                fn(array $pair) => 'left:' . $pair[0],
                fn(array $pair) => 'right:' . $pair[1],
            );
        });

        $this->assertSame('right:right', $this->runtime->unsafeRunSync($io));
    }

    public function testRacePairReturnsLoserFiber(): void
    {
        $left = IO::pure(42);
        $right = IO::sleep(1.0)->map(fn() => 99);

        $io = IO::racePair($left, $right)->flatMap(function (Either $result) {
            return $result->match(
                function (array $pair) {
                    [$value, $loserFiber] = $pair;
                    // Cancel the loser
                    $loserFiber->requestCancel();
                    return IO::pure($value);
                },
                function (array $pair) {
                    [$loserFiber, $value] = $pair;
                    $loserFiber->requestCancel();
                    return IO::pure($value);
                },
            );
        });

        $this->assertSame(42, $this->runtime->unsafeRunSync($io));
    }

    // --- race ---

    public function testRaceLeftWins(): void
    {
        $left = IO::pure('fast');
        $right = IO::sleep(1.0)->map(fn() => 'slow');

        $io = IO::race($left, $right);
        $result = $this->runtime->unsafeRunSync($io);

        $this->assertTrue($result->match(fn($l) => true, fn($r) => false));
        $this->assertSame('fast', $result->match(fn($l) => $l, fn($r) => $r));
    }

    public function testRaceRightWins(): void
    {
        $left = IO::sleep(1.0)->map(fn() => 'slow');
        $right = IO::pure('fast');

        $io = IO::race($left, $right);
        $result = $this->runtime->unsafeRunSync($io);

        $this->assertTrue($result->isRight());
        $this->assertSame('fast', $result->match(fn($l) => $l, fn($r) => $r));
    }

    public function testRaceBothFast(): void
    {
        $left = IO::pure('a');
        $right = IO::pure('b');

        $io = IO::race($left, $right);
        $result = $this->runtime->unsafeRunSync($io);
        // One of them should win
        $value = $result->match(fn($l) => $l, fn($r) => $r);
        $this->assertContains($value, ['a', 'b']);
    }

    // --- both ---

    public function testBothCollectsResults(): void
    {
        $left = IO::pure('hello');
        $right = IO::pure('world');

        $io = IO::both($left, $right);
        [$l, $r] = $this->runtime->unsafeRunSync($io);

        $this->assertSame('hello', $l);
        $this->assertSame('world', $r);
    }

    public function testBothWithSleep(): void
    {
        $left = IO::sleep(0.01)->map(fn() => 'a');
        $right = IO::sleep(0.01)->map(fn() => 'b');

        $io = IO::both($left, $right);
        [$l, $r] = $this->runtime->unsafeRunSync($io);

        $this->assertSame('a', $l);
        $this->assertSame('b', $r);
    }

    public function testBothPropagatesLeftError(): void
    {
        $left = IO::raiseError(new \RuntimeException('left fail'));
        $right = IO::pure('ok');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('left fail');
        $this->runtime->unsafeRunSync(IO::both($left, $right));
    }

    public function testBothPropagatesRightError(): void
    {
        $left = IO::pure('ok');
        $right = IO::raiseError(new \RuntimeException('right fail'));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('right fail');
        $this->runtime->unsafeRunSync(IO::both($left, $right));
    }

    // --- GenSpawn.racePair via instances ---

    public function testInstanceRacePair(): void
    {
        $inst = new \Phpurr\CatsEffect\Instances\IOInstances();
        $io = IO::fix($inst->racePair(IO::pure('a'), IO::pure('b')));
        $result = $this->runtime->unsafeRunSync($io);
        $this->assertInstanceOf(Either::class, $result);
    }
}
