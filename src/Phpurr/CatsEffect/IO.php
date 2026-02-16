<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

use Phpurr\Cats\Core\Kind;
use Phpurr\Cats\Core\BrandAware;

/**
 * IO monad — a lazy, referentially transparent description of a side-effectful computation.
 *
 * Builds an AST (tagged union) that is interpreted by a runtime.
 *
 * @template A The result type
 * @implements Kind<IOKind, A>
 */
final class IO implements Kind, BrandAware
{
    /** @var string */
    private const TAG_PURE = 'pure';
    private const TAG_ERROR = 'error';
    private const TAG_DELAY = 'delay';
    private const TAG_MAP = 'map';
    private const TAG_FLAT_MAP = 'flatMap';
    private const TAG_ATTEMPT = 'attempt';
    private const TAG_HANDLE_ERROR_WITH = 'handleErrorWith';
    private const TAG_CEDE = 'cede';
    private const TAG_START = 'start';
    private const TAG_NEVER = 'never';
    private const TAG_BLOCKING = 'blocking';
    private const TAG_CANCELED = 'canceled';
    private const TAG_ON_CANCEL = 'onCancel';
    private const TAG_UNCANCELABLE = 'uncancelable';
    private const TAG_SLEEP = 'sleep';
    private const TAG_ASYNC = 'async';

    // Frame types for the continuation stack
    private const FRAME_MAP = 0;
    private const FRAME_FLAT_MAP = 1;
    private const FRAME_ATTEMPT = 2;
    private const FRAME_HANDLE_ERROR = 3;
    private const FRAME_ON_CANCEL = 4;

    private function __construct(
        private readonly string $tag,
        private readonly mixed $value = null,
        private readonly ?self $source = null,
        private readonly mixed $fn = null,
        private readonly ?self $source2 = null,
    ) {
    }

    public static function brand(): string
    {
        return IOKind::class;
    }

    // --- Constructors ---

    /**
     * @template B
     * @param B $a
     * @return IO<B>
     */
    public static function pure(mixed $a): self
    {
        return new self(self::TAG_PURE, $a);
    }

    /**
     * @param \Throwable $e
     * @return IO<never>
     */
    public static function raiseError(\Throwable $e): self
    {
        return new self(self::TAG_ERROR, $e);
    }

    /**
     * IO that returns null (unit value).
     * @return IO<null>
     */
    public static function unit(): self
    {
        return self::pure(null);
    }

    /**
     * @template B
     * @param callable(): B $thunk
     * @return IO<B>
     */
    public static function delay(callable $thunk): self
    {
        return new self(self::TAG_DELAY, null, null, $thunk);
    }

    /**
     * Yield to the scheduler (cooperative yield point).
     * @return IO<null>
     */
    /**
     * Suspend a blocking side-effectful computation.
     * In the current Fiber runtime, behaves identically to delay.
     * @template B
     * @param callable(): B $thunk
     * @return IO<B>
     */
    public static function blocking(callable $thunk): self
    {
        return new self(self::TAG_BLOCKING, null, null, $thunk);
    }

    /**
     * Yield to the scheduler (cooperative yield point).
     * @return IO<null>
     */
    public static function cede(): self
    {
        return new self(self::TAG_CEDE);
    }

    /**
     * Never completes.
     * @return IO<never>
     */
    public static function never(): self
    {
        return new self(self::TAG_NEVER);
    }

    /**
     * Self-cancel this fiber.
     * @return IO<never>
     */
    public static function canceled(): self
    {
        return new self(self::TAG_CANCELED);
    }

    /**
     * Run body in an uncancelable region.
     * @param callable(callable(IO): IO): IO<A> $body Receives a $poll function
     * @return IO<A>
     */
    public static function uncancelable(callable $body): self
    {
        return new self(self::TAG_UNCANCELABLE, null, null, $body);
    }

    /**
     * Suspend for a given duration.
     * @param float $seconds Duration in seconds
     * @return IO<null>
     */
    public static function sleep(float $seconds): self
    {
        return new self(self::TAG_SLEEP, $seconds);
    }

    /**
     * Create an asynchronous IO from a callback-based API.
     *
     * The callback receives `callable(Either): void` to signal completion.
     * Returns an optional finalizer IO, or null.
     *
     * @template B
     * @param callable(callable(\Phpurr\Cats\Data\Either): void): (IO|null) $cb
     * @return IO<B>
     */
    public static function async(callable $cb): self
    {
        return new self(self::TAG_ASYNC, null, null, $cb);
    }

    // --- Instance methods ---

    /**
     * @template B
     * @param callable(A): B $f
     * @return IO<B>
     */
    public function map(callable $f): self
    {
        return new self(self::TAG_MAP, null, $this, $f);
    }

    /**
     * @template B
     * @param callable(A): IO<B> $f
     * @return IO<B>
     */
    public function flatMap(callable $f): self
    {
        return new self(self::TAG_FLAT_MAP, null, $this, $f);
    }

    /**
     * Convert errors to Either values.
     * @return IO<Either<Throwable, A>>
     */
    public function attempt(): self
    {
        return new self(self::TAG_ATTEMPT, null, $this);
    }

    /**
     * Handle errors by providing a recovery IO.
     * @param callable(\Throwable): IO<A> $f
     * @return IO<A>
     */
    public function handleErrorWith(callable $f): self
    {
        return new self(self::TAG_HANDLE_ERROR_WITH, null, $this, $f);
    }

    /**
     * Spawn this IO as a concurrent fiber.
     * @return IO<IOFiber<A>>
     */
    public function start(): self
    {
        return new self(self::TAG_START, null, $this);
    }

    /**
     * Register a finalizer to run if this IO is canceled.
     * @param IO<mixed> $finalizer
     * @return IO<A>
     */
    public function onCancel(IO $finalizer): self
    {
        return new self(self::TAG_ON_CANCEL, null, $this, null, $finalizer);
    }

    /**
     * Guarantee that a finalizer runs regardless of outcome (success, error, or cancel).
     * @param IO<mixed> $finalizer
     * @return IO<A>
     */
    public function guarantee(IO $finalizer): self
    {
        return $this
            ->onCancel($finalizer)
            ->attempt()
            ->flatMap(function ($either) use ($finalizer) {
                return $finalizer->flatMap(function () use ($either) {
                    return $either->match(
                        fn(\Throwable $e) => IO::raiseError($e),
                        fn($a) => IO::pure($a),
                    );
                });
            });
    }

    // --- Race combinators ---

    /**
     * Race two IOs. Returns Either<[A, IOFiber<B>], [IOFiber<A>, B]>.
     * The winner's value and the loser's fiber are returned.
     *
     * @template A
     * @template B
     * @param IO<A> $left
     * @param IO<B> $right
     * @return IO<\Phpurr\Cats\Data\Either>
     */
    public static function racePair(self $left, self $right): self
    {
        return $left->start()->flatMap(function (IOFiber $leftFiber) use ($right) {
            return $right->start()->flatMap(function (IOFiber $rightFiber) use ($leftFiber) {
                // Poll loop: cede until one completes
                $poll = null;
                $poll = function () use ($leftFiber, $rightFiber, &$poll): self {
                    return self::delay(function () use ($leftFiber, $rightFiber) {
                        $lo = $leftFiber->getOutcome();
                        $ro = $rightFiber->getOutcome();
                        return [$lo, $ro];
                    })->flatMap(function ($outcomes) use ($leftFiber, $rightFiber, &$poll) {
                        [$lo, $ro] = $outcomes;

                        if ($lo !== null) {
                            // Left completed first
                            $value = $lo->match(
                                fn(self $r) => $r->unsafeRunSync(),
                                fn(\Throwable $e) => throw $e,
                                fn() => throw new CanceledException(),
                            );
                            return self::pure(\Phpurr\Cats\Data\Either::left([$value, $rightFiber]));
                        }

                        if ($ro !== null) {
                            // Right completed first
                            $value = $ro->match(
                                fn(self $r) => $r->unsafeRunSync(),
                                fn(\Throwable $e) => throw $e,
                                fn() => throw new CanceledException(),
                            );
                            return self::pure(\Phpurr\Cats\Data\Either::right([$leftFiber, $value]));
                        }

                        return self::cede()->flatMap(fn() => ($poll)());
                    });
                };

                return $poll();
            });
        });
    }

    /**
     * Race two IOs, returning Either<A, B> with the winner's value.
     * The loser is canceled.
     *
     * @template A
     * @template B
     * @param IO<A> $left
     * @param IO<B> $right
     * @return IO<\Phpurr\Cats\Data\Either<A, B>>
     */
    public static function race(self $left, self $right): self
    {
        return self::racePair($left, $right)->flatMap(function (\Phpurr\Cats\Data\Either $result) {
            return $result->match(
                function (array $pair) {
                    [$value, $loserFiber] = $pair;
                    $loserFiber->requestCancel();
                    return self::pure(\Phpurr\Cats\Data\Either::left($value));
                },
                function (array $pair) {
                    [$loserFiber, $value] = $pair;
                    $loserFiber->requestCancel();
                    return self::pure(\Phpurr\Cats\Data\Either::right($value));
                },
            );
        });
    }

    /**
     * Run two IOs concurrently and collect both results.
     *
     * @template A
     * @template B
     * @param IO<A> $left
     * @param IO<B> $right
     * @return IO<array{A, B}>
     */
    public static function both(self $left, self $right): self
    {
        return $left->start()->flatMap(function (IOFiber $leftFiber) use ($right) {
            return $right->start()->flatMap(function (IOFiber $rightFiber) use ($leftFiber) {
                // Poll until both complete
                $poll = null;
                $poll = function () use ($leftFiber, $rightFiber, &$poll): self {
                    return self::delay(function () use ($leftFiber, $rightFiber) {
                        return [$leftFiber->getOutcome(), $rightFiber->getOutcome()];
                    })->flatMap(function ($outcomes) use (&$poll) {
                        [$lo, $ro] = $outcomes;

                        if ($lo !== null && $ro !== null) {
                            $leftVal = $lo->match(
                                fn(self $r) => $r->unsafeRunSync(),
                                fn(\Throwable $e) => throw $e,
                                fn() => throw new CanceledException(),
                            );
                            $rightVal = $ro->match(
                                fn(self $r) => $r->unsafeRunSync(),
                                fn(\Throwable $e) => throw $e,
                                fn() => throw new CanceledException(),
                            );
                            return self::pure([$leftVal, $rightVal]);
                        }

                        // If one errored, propagate immediately
                        foreach ([$lo, $ro] as $o) {
                            if ($o !== null) {
                                $o->match(
                                    fn(self $r) => null, // success — wait for the other
                                    fn(\Throwable $e) => throw $e,
                                    fn() => throw new CanceledException(),
                                );
                            }
                        }

                        return self::cede()->flatMap(fn() => ($poll)());
                    });
                };

                return $poll();
            });
        });
    }

    // --- Execution ---

    /**
     * Run this IO synchronously using a trampoline interpreter.
     * UNSAFE — breaks referential transparency.
     *
     * @return A
     * @throws \Throwable
     */
    public function unsafeRunSync(): mixed
    {
        return $this->unsafeRunSyncWith();
    }

    /**
     * Run with runtime callbacks for fiber-aware operations.
     * @internal Used by FiberRuntime.
     */
    public function unsafeRunSyncWith(
        ?callable $onCede = null,
        ?callable $onStart = null,
        ?callable $onNever = null,
        ?callable $onSleep = null,
        ?callable $onAsync = null,
    ): mixed {
        $current = $this;
        /** @var array<array{int, mixed}> $stack */
        $stack = [];

        while (true) {
            switch ($current->tag) {
                case self::TAG_PURE:
                    $value = $current->value;
                    // Unwind success through the continuation stack
                    while (!empty($stack)) {
                        $frame = array_pop($stack);
                        switch ($frame[0]) {
                            case self::FRAME_MAP:
                                try {
                                    $value = ($frame[1])($value);
                                } catch (\Throwable $e) {
                                    $current = self::raiseError($e);
                                    break 3; // back to main while
                                }
                                break;
                            case self::FRAME_FLAT_MAP:
                                try {
                                    $current = ($frame[1])($value);
                                } catch (\Throwable $e) {
                                    $current = self::raiseError($e);
                                }
                                break 3; // back to main while
                            case self::FRAME_ATTEMPT:
                                $value = \Phpurr\Cats\Data\Either::right($value);
                                break;
                            case self::FRAME_HANDLE_ERROR:
                                // No error, skip handler
                                break;
                            case self::FRAME_ON_CANCEL:
                                // No cancel, skip finalizer
                                break;
                        }
                    }
                    return $value;

                case self::TAG_ERROR:
                    $error = $current->value;
                    // Unwind error through the continuation stack
                    while (!empty($stack)) {
                        $frame = array_pop($stack);
                        switch ($frame[0]) {
                            case self::FRAME_ATTEMPT:
                                $current = self::pure(
                                    \Phpurr\Cats\Data\Either::left($error)
                                );
                                break 3; // back to main while
                            case self::FRAME_HANDLE_ERROR:
                                try {
                                    $current = ($frame[1])($error);
                                } catch (\Throwable $e) {
                                    $error = $e;
                                    continue 2; // continue unwinding
                                }
                                break 3; // back to main while
                            case self::FRAME_ON_CANCEL:
                                // Not a cancel, skip finalizer on error path
                                break;
                            default:
                                // Skip map/flatMap frames on error path
                                break;
                        }
                    }
                    throw $error;

                case self::TAG_DELAY:
                case self::TAG_BLOCKING:
                    try {
                        $current = self::pure(($current->fn)());
                    } catch (\Throwable $e) {
                        $current = self::raiseError($e);
                    }
                    break;

                case self::TAG_MAP:
                    $stack[] = [self::FRAME_MAP, $current->fn];
                    $current = $current->source;
                    break;

                case self::TAG_FLAT_MAP:
                    $stack[] = [self::FRAME_FLAT_MAP, $current->fn];
                    $current = $current->source;
                    break;

                case self::TAG_ATTEMPT:
                    $stack[] = [self::FRAME_ATTEMPT, null];
                    $current = $current->source;
                    break;

                case self::TAG_HANDLE_ERROR_WITH:
                    $stack[] = [self::FRAME_HANDLE_ERROR, $current->fn];
                    $current = $current->source;
                    break;

                case self::TAG_CEDE:
                    if ($onCede) {
                        $onCede();
                    }
                    $current = self::pure(null);
                    break;

                case self::TAG_SLEEP:
                    if ($onSleep) {
                        $onSleep($current->value);
                    }
                    $current = self::pure(null);
                    break;

                case self::TAG_ASYNC:
                    if ($onAsync) {
                        $result = $onAsync($current->fn);
                    } else {
                        // Synchronous fallback: invoke callback, collect result
                        $result = null;
                        $cb = function (\Phpurr\Cats\Data\Either $either) use (&$result) {
                            $result = $either;
                        };
                        ($current->fn)($cb);
                    }
                    if ($result === null) {
                        throw new \LogicException('Async callback was not invoked');
                    }
                    $current = $result->match(
                        fn(\Throwable $e) => self::raiseError($e),
                        fn($a) => self::pure($a),
                    );
                    break;

                case self::TAG_START:
                    if ($onStart === null) {
                        throw new \LogicException('Start requires a FiberRuntime');
                    }
                    $fiber = $onStart($current->source);
                    $current = self::pure($fiber);
                    break;

                case self::TAG_NEVER:
                    if ($onNever) {
                        $onNever();
                    }
                    throw new \LogicException('Never should not return');

                case self::TAG_CANCELED:
                    // Unwind cancel through the continuation stack
                    while (!empty($stack)) {
                        $frame = array_pop($stack);
                        if ($frame[0] === self::FRAME_ON_CANCEL) {
                            // Run finalizer
                            try {
                                $frame[1]->unsafeRunSyncWith($onCede, $onStart, $onNever);
                            } catch (\Throwable) {
                                // Swallow finalizer errors during cancelation
                            }
                        }
                        // Skip all other frame types on cancel path
                    }
                    throw new CanceledException();

                case self::TAG_ON_CANCEL:
                    $stack[] = [self::FRAME_ON_CANCEL, $current->source2];
                    $current = $current->source;
                    break;

                case self::TAG_UNCANCELABLE:
                    // Evaluate the body, passing a $poll function (identity for now)
                    $poll = fn(IO $io) => $io;
                    $current = ($current->fn)($poll);
                    break;

                default:
                    throw new \LogicException("Unknown IO tag: {$current->tag}");
            }
        }
    }

    // --- Kind machinery ---

    /**
     * @template B
     * @param Kind<IOKind, B> $kind
     * @return IO<B>
     */
    public static function fix(Kind $kind): self
    {
        assert($kind instanceof self);
        return $kind;
    }
}
