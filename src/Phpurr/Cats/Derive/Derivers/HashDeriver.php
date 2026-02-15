<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Deriver;
use Phpurr\Cats\Kernel\Eq;
use Phpurr\Cats\Kernel\Hash;
use ReflectionClass;
use ReflectionProperty;

/**
 * Derives Hash instances using crc32(serialize()) over all readonly property values.
 *
 * Equality is delegated to the EqDeriver (or derived Eq instance) when available,
 * otherwise falls back to === comparison on all properties.
 */
final class HashDeriver implements Deriver
{
    use ReadsProperties;

    public function typeclassInterface(): string
    {
        return Hash::class;
    }

    public function derive(ReflectionClass $class, DerivationEngine $engine): object
    {
        $properties = $this->getReadonlyProperties($class);

        return new class ($properties, $engine) implements Hash {
            /** @var list<ReflectionProperty> */
            private readonly array $properties;
            private readonly DerivationEngine $engine;

            /**
             * @param list<ReflectionProperty> $properties
             */
            public function __construct(array $properties, DerivationEngine $engine)
            {
                $this->properties = $properties;
                $this->engine = $engine;
            }

            public function hash(mixed $a): int
            {
                $values = [];
                foreach ($this->properties as $prop) {
                    $values[] = $prop->getValue($a);
                }

                return crc32(serialize($values));
            }

            public function eqv(mixed $x, mixed $y): bool
            {
                if ($x === $y) {
                    return true;
                }

                foreach ($this->properties as $prop) {
                    $vx = $prop->getValue($x);
                    $vy = $prop->getValue($y);

                    if (is_object($vx) && is_object($vy) && $vx::class === $vy::class) {
                        $propClass = $vx::class;
                        if ($this->engine->canDerive($propClass, Eq::class)) {
                            /** @var Eq<mixed> $eq */
                            $eq = $this->engine->derive($propClass, Eq::class);
                            if (!$eq->eqv($vx, $vy)) {
                                return false;
                            }
                            continue;
                        }
                    }

                    if ($vx !== $vy) {
                        return false;
                    }
                }

                return true;
            }

            public function neqv(mixed $x, mixed $y): bool
            {
                return !$this->eqv($x, $y);
            }
        };
    }
}
