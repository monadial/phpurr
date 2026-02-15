<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use Phpurr\Cats\Derive\DerivationEngine;
use Phpurr\Cats\Derive\Deriver;
use Phpurr\Cats\Kernel\Eq;
use ReflectionClass;
use ReflectionProperty;

/**
 * Derives Eq instances by comparing all readonly properties using ===.
 *
 * For nested objects whose class has #[Derives(Eq::class)], the engine
 * is used to recursively resolve an Eq instance.
 */
final class EqDeriver implements Deriver
{
    public function typeclassInterface(): string
    {
        return Eq::class;
    }

    public function derive(ReflectionClass $class, DerivationEngine $engine): object
    {
        $properties = $this->getReadonlyProperties($class);

        return new class ($properties, $engine) implements Eq {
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

            public function eqv(mixed $x, mixed $y): bool
            {
                if ($x === $y) {
                    return true;
                }

                foreach ($this->properties as $prop) {
                    $vx = $prop->getValue($x);
                    $vy = $prop->getValue($y);

                    if (is_object($vx) && is_object($vy)) {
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

    /**
     * @param ReflectionClass<object> $class
     * @return list<ReflectionProperty>
     */
    private function getReadonlyProperties(ReflectionClass $class): array
    {
        $properties = [];
        foreach ($class->getProperties() as $prop) {
            if ($prop->isReadOnly()) {
                $properties[] = $prop;
            }
        }

        return $properties;
    }
}
