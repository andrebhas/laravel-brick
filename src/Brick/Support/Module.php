<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Support;

/**
 * Represents a single module (brick) in the application.
 *
 * Encapsulates all metadata from module.json and provides
 * helper methods for resolving paths and namespaces.
 */
class Module
{
    /**
     * @param array<string, mixed> $manifest The parsed module.json data
     */
    public function __construct(
        protected readonly string $path,
        protected readonly array $manifest,
    ) {}

    /**
     * Get the module's name (PascalCase).
     */
    public function getName(): string
    {
        return $this->manifest['name'] ?? basename($this->path);
    }

    /**
     * Get the module's description.
     */
    public function getDescription(): string
    {
        return $this->manifest['description'] ?? '';
    }

    /**
     * Get the module's version string.
     */
    public function getVersion(): string
    {
        return $this->manifest['version'] ?? '1.0.0';
    }

    /**
     * Determine if the module is active.
     */
    public function isActive(): bool
    {
        return (bool) ($this->manifest['active'] ?? false);
    }

    /**
     * Get the module's root path, optionally with a sub-path appended.
     */
    public function getPath(string $subpath = ''): string
    {
        $base = rtrim($this->path, DIRECTORY_SEPARATOR);

        if ($subpath === '') {
            return $base;
        }

        return $base . DIRECTORY_SEPARATOR . ltrim($subpath, DIRECTORY_SEPARATOR);
    }

    /**
     * Get the module's root PHP namespace.
     */
    public function getNamespace(): string
    {
        return $this->manifest['namespace'] ?? 'App\\Bricks\\' . $this->getName();
    }

    /**
     * Get list of module names this module depends on.
     *
     * @return string[]
     */
    public function getDependencies(): array
    {
        return $this->manifest['dependencies'] ?? [];
    }

    /**
     * Get the fully-qualified class name of the module's bridge.
     * Returns null if the module has no bridge configured.
     */
    public function getBridgeClass(): ?string
    {
        $bridge = $this->manifest['bridge'] ?? null;

        if (! $bridge || ! isset($bridge['class'])) {
            return null;
        }

        return $bridge['class'];
    }

    /**
     * Determine if the module has a bridge configured.
     */
    public function hasBridge(): bool
    {
        return $this->getBridgeClass() !== null;
    }

    /**
     * Get the module's author information.
     *
     * @return array<string, string>
     */
    public function getAuthor(): array
    {
        return $this->manifest['author'] ?? [];
    }

    /**
     * Get the module's order priority for booting.
     * Lower numbers boot first.
     */
    public function getOrder(): int
    {
        return (int) ($this->manifest['order'] ?? 0);
    }

    /**
     * Get the raw manifest array.
     *
     * @return array<string, mixed>
     */
    public function getManifest(): array
    {
        return $this->manifest;
    }

    /**
     * Get the path to the module's manifest file.
     */
    public function getManifestPath(): string
    {
        return $this->getPath('module.json');
    }

    /**
     * Check if a specific sub-path exists within the module.
     */
    public function hasPath(string $subpath): bool
    {
        return file_exists($this->getPath($subpath));
    }

    /**
     * Convert to array representation.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name'        => $this->getName(),
            'description' => $this->getDescription(),
            'version'     => $this->getVersion(),
            'active'      => $this->isActive(),
            'namespace'   => $this->getNamespace(),
            'path'        => $this->getPath(),
            'has_bridge'  => $this->hasBridge(),
            'bridge'      => $this->getBridgeClass(),
            'dependencies' => $this->getDependencies(),
        ];
    }
}
