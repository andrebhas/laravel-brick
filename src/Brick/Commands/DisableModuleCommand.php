<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Disable a module by setting active: false in its manifest.
 */
class DisableModuleCommand extends Command
{
    protected $signature = 'brick:disable
                            {module : The name of the module to disable}
                            {--force : Disable even if other modules depend on it}';

    protected $description = 'Disable a Brick module';

    public function __construct(
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = $this->argument('module');

        try {
            $module = $this->manager->disable($name, (bool) $this->option('force'));
            $this->components->info("Module [{$module->getName()}] has been disabled.");
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
