<?php

declare(strict_types=1);

namespace Phpurr\Cats\Derive\Derivers;

use ReflectionClass;
use ReflectionProperty;

/**
 * Shared utility for derivers that need to inspect readonly properties.
 */
trait ReadsProperties
{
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
