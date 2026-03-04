<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Enable a module by setting active: true in its manifest.
 */
class EnableModuleCommand extends Command
{
    protected $signature = 'brick:enable
                            {module : The name of the module to enable}
                            {--force : Enable even if dependencies are missing}';

    protected $description = 'Enable a Brick module';

    public function __construct(
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = $this->argument('module');

        try {
            $module = $this->manager->enable($name, (bool) $this->option('force'));
            $this->components->info("Module [{$module->getName()}] has been enabled.");
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
