<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;

/**
 * Refresh (rollback + re-run) migrations for a specific module.
 */
class RefreshModuleCommand extends Command
{
    protected $signature = 'brick:refresh
                            {module : The name of the module}
                            {--seed : Run module seeders after refreshing}
                            {--force : Force the refresh in production}';

    protected $description = 'Refresh (rollback + re-run) migrations for a specific Brick module';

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

        $migrationPath = $module->getPath('Database/Migrations');

        $options = [
            '--path'     => $migrationPath,
            '--realpath' => true,
        ];

        if ($this->option('force')) {
            $options['--force'] = true;
        }

        $this->components->info("Refreshing migrations for module [{$moduleName}]...");

        // Rollback first
        $this->call('migrate:rollback', array_merge($options, ['--step' => 999]));

        // Then re-run
        $this->call('migrate', $options);

        if ($this->option('seed')) {
            $this->call('brick:seed', ['module' => $moduleName]);
        }

        return self::SUCCESS;
    }
}
