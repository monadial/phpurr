<?php

declare(strict_types=1);

namespace Phpurr\CatsEffect;

/**
 * Internal exception used to signal cancelation through the IO interpreter.
 * Not part of the public API — caught by the runtime to produce CanceledOutcome.
 */
final class CanceledException extends \Exception
{
}
