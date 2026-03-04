<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge\Contracts;

/**
 * Contract for module bridge classes.
 *
 * Implementing this interface allows a module to expose methods
 * for cross-module communication via the InternalGateway.
 *
 * Bridge classes should be registered with a unique bridge name
 * that other modules will use to call their methods.
 */
interface Bridgeable
{
    /**
     * Return the list of method names that are exposed via the bridge.
     * Only listed methods can be called through the InternalGateway.
     *
     * @return string[]
     */
    public static function getExposedMethods(): array;

    /**
     * Return the unique identifier for this bridge.
     * By convention this should be the module name (PascalCase).
     */
    public static function getBridgeName(): string;
}
