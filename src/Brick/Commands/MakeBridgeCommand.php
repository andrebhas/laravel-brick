<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Generate a Bridge class for an existing module.
 */
class MakeBridgeCommand extends Command
{
    protected $signature = 'brick:make-bridge
                            {module : The name of the module}
                            {--force : Overwrite existing bridge}';

    protected $description = 'Generate a Bridge class for a module';

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $moduleName = $this->argument('module');

        try {
            $module = $this->manager->find($moduleName);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $bridgePath = $module->getPath("Bridge/{$moduleName}Bridge.php");

        if ($this->files->exists($bridgePath) && ! $this->option('force')) {
            $this->error("Bridge for [{$moduleName}] already exists. Use --force to overwrite.");
            return self::FAILURE;
        }

        $this->files->ensureDirectoryExists(dirname($bridgePath));

        $stubPath = __DIR__ . '/../Stubs/bridge/bridge.php.stub';
        $stub = $this->files->get($stubPath);

        $content = strtr($stub, [
            '{{ module }}'    => $moduleName,
            '{{ namespace }}' => $module->getNamespace(),
            '{{ class }}'     => $moduleName,
            '{{ date }}'      => now()->toDateString(),
        ]);

        $this->files->put($bridgePath, $content);

        // Update module.json to register the bridge
        $bridgeClass = $module->getNamespace() . "\\Bridge\\{$moduleName}Bridge";
        $this->manager->updateManifest($module, [
            'bridge' => ['class' => $bridgeClass],
        ]);

        $this->components->info("Bridge [{$moduleName}Bridge] created at [{$bridgePath}]");
        $this->line("  Bridge class: <comment>{$bridgeClass}</comment>");

        return self::SUCCESS;
    }
}
