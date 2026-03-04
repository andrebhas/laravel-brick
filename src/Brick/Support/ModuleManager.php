<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Support;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;

/**
 * Manages the discovery, registration, and state of all modules (bricks).
 *
 * This class is responsible for scanning the modules directory, reading
 * module manifests, and providing enabling/disabling functionality.
 * It is intentionally free of static state to support Laravel Octane.
 */
class ModuleManager
{
    /**
     * In-memory cache of discovered modules, keyed by module name.
     *
     * @var array<string, Module>|null
     */
    protected ?array $modules = null;

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly string $modulesPath,
    ) {}

    /**
     * Scan the modules directory and return all discovered Module instances.
     *
     * @return array<string, Module>
     */
    public function scanModules(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        $this->modules = [];

        if (! $this->files->isDirectory($this->modulesPath)) {
            return $this->modules;
        }

        $directories = $this->files->directories($this->modulesPath);

        foreach ($directories as $directory) {
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'module.json';

            if (! $this->files->exists($manifestPath)) {
                continue;
            }

            try {
                $manifest = json_decode(
                    $this->files->get($manifestPath),
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                );

                $module = new Module($directory, $manifest);
                $this->modules[$module->getName()] = $module;
            } catch (\JsonException $e) {
                // Skip modules with invalid JSON manifests
                continue;
            }
        }

        // Sort by order priority
        uasort($this->modules, fn (Module $a, Module $b) => $a->getOrder() <=> $b->getOrder());

        return $this->modules;
    }

    /**
     * Clear the in-memory module cache, forcing a re-scan on the next call.
     */
    public function flush(): void
    {
        $this->modules = null;
    }

    /**
     * Get only the currently active modules.
     *
     * @return array<string, Module>
     */
    public function getActiveModules(): array
    {
        return array_filter(
            $this->scanModules(),
            fn (Module $module) => $module->isActive(),
        );
    }

    /**
     * Find a module by name (case-insensitive).
     *
     * @throws RuntimeException if the module is not found
     */
    public function find(string $name): Module
    {
        $modules = $this->scanModules();

        // Exact match first
        if (isset($modules[$name])) {
            return $modules[$name];
        }

        // Case-insensitive fallback
        foreach ($modules as $module) {
            if (strtolower($module->getName()) === strtolower($name)) {
                return $module;
            }
        }

        throw new RuntimeException("Module [{$name}] not found.");
    }

    /**
     * Determine if a module exists by name.
     */
    public function exists(string $name): bool
    {
        try {
            $this->find($name);
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * Enable a module by updating its manifest.
     *
     * @throws RuntimeException when dependencies are missing and $force is false
     */
    public function enable(string $name, bool $force = false): Module
    {
        $module = $this->find($name);

        if ($module->isActive()) {
            return $module;
        }

        // Check dependencies
        if (! $force) {
            $this->assertDependenciesActive($module);
        }

        $this->updateManifest($module, ['active' => true]);
        $this->flush();

        return $this->find($name);
    }

    /**
     * Disable a module by updating its manifest.
     *
     * @throws RuntimeException when other active modules depend on this one
     */
    public function disable(string $name, bool $force = false): Module
    {
        $module = $this->find($name);

        if (! $module->isActive()) {
            return $module;
        }

        // Check that no active module depends on this one
        if (! $force) {
            $this->assertNoDependents($module);
        }

        $this->updateManifest($module, ['active' => false]);
        $this->flush();

        return $this->find($name);
    }

    /**
     * Get all modules that depend on the given module.
     *
     * @return array<string, Module>
     */
    public function getDependents(Module $module): array
    {
        return array_filter(
            $this->scanModules(),
            fn (Module $m) => in_array($module->getName(), $m->getDependencies(), true),
        );
    }

    /**
     * Update fields in a module's manifest JSON file.
     *
     * @param array<string, mixed> $data
     */
    public function updateManifest(Module $module, array $data): void
    {
        $manifest = array_merge($module->getManifest(), $data);

        $this->files->put(
            $module->getManifestPath(),
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    /**
     * Assert that all dependencies of a module are active.
     *
     * @throws RuntimeException
     */
    protected function assertDependenciesActive(Module $module): void
    {
        $missing = [];

        foreach ($module->getDependencies() as $dependency) {
            if (! $this->exists($dependency)) {
                $missing[] = $dependency . ' (not found)';
                continue;
            }

            $dep = $this->find($dependency);
            if (! $dep->isActive()) {
                $missing[] = $dependency . ' (inactive)';
            }
        }

        if (! empty($missing)) {
            throw new RuntimeException(
                "Cannot enable [{$module->getName()}]. Missing dependencies: "
                . implode(', ', $missing)
                . ". Use --force to override.",
            );
        }
    }

    /**
     * Assert that no active module depends on the given module.
     *
     * @throws RuntimeException
     */
    protected function assertNoDependents(Module $module): void
    {
        $activeDependents = array_filter(
            $this->getDependents($module),
            fn (Module $m) => $m->isActive(),
        );

        if (! empty($activeDependents)) {
            $names = implode(', ', array_keys($activeDependents));
            throw new RuntimeException(
                "Cannot disable [{$module->getName()}]. Active modules depend on it: "
                . $names
                . ". Use --force to override.",
            );
        }
    }
}
