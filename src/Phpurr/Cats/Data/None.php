<?php

declare(strict_types=1);

namespace Phpurr\Cats\Data;

/**
 * @extends Option<never>
 */
final class None extends Option
{
    private static ?self $instance = null;

    private function __construct()
    {
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function match(callable $some, callable $none): mixed
    {
        return $none();
    }

    public function isDefined(): bool
    {
        return false;
    }

    public function getOrElse(mixed $default): mixed
    {
        return $default;
    }

    public function orElse(callable $alternative): Option
    {
        return $alternative();
    }

    public function getOrNull(): mixed
    {
        return null;
    }
}
