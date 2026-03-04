<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;

/**
 * Run database seeders for a specific module.
 */
class SeedModuleCommand extends Command
{
    protected $signature = 'brick:seed
                            {module : The name of the module}
                            {--class= : The name of the seeder class to run}
                            {--force : Force the seeder to run in production}';

    protected $description = 'Run seeders for a specific Brick module';

    public function __construct(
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

        $seederClass = $this->option('class') ?: $module->getNamespace() . "\\Database\\Seeders\\{$moduleName}Seeder";

        if (! class_exists($seederClass)) {
            $this->components->error("Seeder class [{$seederClass}] does not exist.");
            $this->line("Tip: Make sure you added the module's namespace to autoload in composer.json.");
            return self::FAILURE;
        }

        $options = [
            '--class' => $seederClass,
        ];

        if ($this->option('force')) {
            $options['--force'] = true;
        }

        $this->components->info("Running seeders for module [{$moduleName}]...");
        $this->call('db:seed', $options);

        return self::SUCCESS;
    }
}
