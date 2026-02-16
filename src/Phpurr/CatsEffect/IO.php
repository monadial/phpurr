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

    // Frame types for the continuation stack
    private const FRAME_MAP = 0;
    private const FRAME_FLAT_MAP = 1;
    private const FRAME_ATTEMPT = 2;
    private const FRAME_HANDLE_ERROR = 3;

    private function __construct(
        private readonly string $tag,
        private readonly mixed $value = null,
        private readonly ?self $source = null,
        private readonly mixed $fn = null,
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
                            default:
                                // Skip map/flatMap frames on error path
                                break;
                        }
                    }
                    throw $error;

                case self::TAG_DELAY:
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
