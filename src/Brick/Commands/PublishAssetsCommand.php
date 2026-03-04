<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\Module;
use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Publish frontend assets from one or all modules to the public directory.
 */
class PublishAssetsCommand extends Command
{
    protected $signature = 'brick:publish-assets
                            {module? : Publish assets for a specific module only}
                            {--symlink : Create symlinks instead of copying files}
                            {--force : Overwrite existing published assets}';

    protected $description = 'Publish module frontend assets to the public directory';

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $moduleName = $this->argument('module');
        $useSymlink = $this->option('symlink');

        if ($moduleName) {
            try {
                $module = $this->manager->find($moduleName);
                $this->publishModule($module, $useSymlink);
            } catch (\RuntimeException $e) {
                $this->error($e->getMessage());
                return self::FAILURE;
            }
        } else {
            foreach ($this->manager->getActiveModules() as $module) {
                $this->publishModule($module, $useSymlink);
            }
        }

        return self::SUCCESS;
    }

    protected function publishModule(Module $module, bool $useSymlink): void
    {
        $assetsPath = $module->getPath('Resources/assets');

        if (! $this->files->isDirectory($assetsPath)) {
            $this->line("  Skipping [{$module->getName()}] – no assets directory found.");
            return;
        }

        $publicBase = config('brick.assets.public_path', public_path('bricks'));
        $publicPath = $publicBase . DIRECTORY_SEPARATOR . strtolower($module->getName());

        if ($useSymlink) {
            if ($this->files->exists($publicPath)) {
                $this->files->delete($publicPath);
            }
            symlink($assetsPath, $publicPath);
            $this->components->info("Symlinked [{$module->getName()}] assets to [{$publicPath}]");
        } else {
            $this->files->ensureDirectoryExists($publicPath);
            $this->files->copyDirectory($assetsPath, $publicPath);
            $this->components->info("Copied [{$module->getName()}] assets to [{$publicPath}]");
        }
    }
}
