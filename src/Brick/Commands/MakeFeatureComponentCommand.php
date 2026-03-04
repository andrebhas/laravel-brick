<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

abstract class MakeFeatureComponentCommand extends Command
{
    /**
     * Get the stub file for the generator.
     */
    abstract protected function getStub(): string;

    /**
     * Get the default namespace for the class.
     */
    abstract protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string;

    /**
     * Get the suffix to determine the class name.
     */
    abstract protected function getClassSuffix(): string;

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $moduleName = $this->argument('module');
        $featureName = $this->argument('feature');
        $name = $this->argument('name');

        try {
            $module = $this->manager->find($moduleName);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        
        $className = $this->getClassName($name ?? $featureName);

        // If no feature is given, place in default component folders
        // Except for Feature commands itself. The signature handles feature optionally.
        if (empty($featureName)) {
            $namespace = $this->getLegacyNamespace($module->getNamespace());
            $path = $module->getPath($this->getLegacyPath());
            $fullPath = "{$path}/{$className}.php";
        } else {
            $namespace = $this->getDefaultNamespace($module->getNamespace(), $featureName);
            $path = $module->getPath("Features/{$featureName}");
            $fullPath = "{$path}/{$className}.php";
        }

        if ($this->files->exists($fullPath) && ! $this->option('force')) {
            $this->error("Component [{$className}] already exists at {$fullPath}.");
            file_put_contents('/tmp/action_debug.txt', 'Already exists: ' . $fullPath);
            return self::FAILURE;
        }

        try {
            $this->files->ensureDirectoryExists(dirname($fullPath));

            $stub = $this->files->get($this->getStub());

            $content = str_replace(
                ['{{ namespace }}', '{{ class }}'],
                [$namespace, $className],
                $stub
            );

            $this->files->put($fullPath, $content);

            $this->info("Generated [{$className}] at [{$fullPath}]");
            file_put_contents('/tmp/action_debug.txt', "Success: {$fullPath}");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            file_put_contents('/tmp/action_debug.txt', 'Exception: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return self::FAILURE;
        }
    }

    protected function getClassName(string $name): string
    {
        $suffix = $this->getClassSuffix();
        
        if ($suffix !== '' && !str_ends_with($name, $suffix)) {
            $name .= $suffix;
        }

        return ucfirst(str_replace(['-', '_', ' '], '', $name));
    }

    /**
     * Path when --features is NOT used, or feature is not provided.
     */
    abstract protected function getLegacyPath(): string;

    /**
     * Namespace when --features is NOT used, or feature is not provided.
     */
    abstract protected function getLegacyNamespace(string $moduleNamespace): string;
}
