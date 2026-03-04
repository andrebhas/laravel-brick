<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;

/**
 * Run database migrations for a specific module.
 */
class MigrateModuleCommand extends Command
{
    protected $signature = 'brick:migrate
                            {module : The name of the module}
                            {--force : Force the migration to run in production}
                            {--pretend : Dump the SQL queries instead of running them}
                            {--step : Force the migrations to be run so they can be rolled back individually}';

    protected $description = 'Run migrations for a specific Brick module';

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

        if (! is_dir($migrationPath)) {
            $this->components->warn("No migrations directory found for module [{$moduleName}].");
            return self::SUCCESS;
        }

        $this->components->info("Running migrations for module [{$moduleName}]...");

        $options = [
            '--path'    => $migrationPath,
            '--realpath' => true,
        ];

        if ($this->option('force')) {
            $options['--force'] = true;
        }

        if ($this->option('pretend')) {
            $options['--pretend'] = true;
        }

        if ($this->option('step')) {
            $options['--step'] = true;
        }

        $this->call('migrate', $options);

        return self::SUCCESS;
    }
}
