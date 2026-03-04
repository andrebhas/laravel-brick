<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakeDtoCommand extends Command
{
    protected $signature = 'brick:make-dto {module} {name} {--feature=} {--shared} {--force}';

    protected $description = 'Create a new DTO class for a module or feature';

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $moduleName = $this->argument('module');
        $className = $this->argument('name');
        $featureName = $this->option('feature');
        $isShared = $this->option('shared') || ! $featureName;
        $force = $this->option('force');

        try {
            $module = $this->manager->find($moduleName);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        if ($featureName) {
            $featurePath = $module->getPath("Features/{$featureName}");
            if (! $this->files->exists($featurePath)) {
                $this->error("Feature [{$featureName}] does not exist in module [{$moduleName}]. Please create the feature first.");
                return self::FAILURE;
            }
            $targetPath = $module->getPath("Features/{$featureName}/DTOs/{$className}.php");
            $namespace = $module->getNamespace() . "\\Features\\{$featureName}\\DTOs";
            
            $this->info("Creating DTO [{$className}] in feature [{$featureName}] of module [{$moduleName}]...");
        } else {
            $targetPath = $module->getPath("DTOs/{$className}.php");
            $namespace = $module->getNamespace() . "\\DTOs";
            
            $this->info("Creating shared DTO [{$className}] in module [{$moduleName}]...");
        }

        if ($this->files->exists($targetPath) && ! $force) {
            if (! $this->confirm("The [{$className}] DTO already exists. Do you want to overwrite it?")) {
                $this->info('DTO creation cancelled.');
                return self::SUCCESS;
            }
        }

        $this->ensureDirectoryExists(dirname($targetPath));

        $stub = $this->files->get(__DIR__.'/../Stubs/dto.stub');

        $content = str_replace(
            ['{{namespace}}', '{{className}}'],
            [$namespace, $className],
            $stub
        );

        $this->files->put($targetPath, $content);

        $this->info("DTO [{$className}] successfully created!");

        return self::SUCCESS;
    }

    protected function ensureDirectoryExists(string $path): void
    {
        if (! $this->files->isDirectory($path)) {
            $this->files->makeDirectory($path, 0755, true);
        }
    }
}
