<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;

/**
 * Rollback migrations for a specific module.
 */
class RollbackModuleCommand extends Command
{
    protected $signature = 'brick:rollback
                            {module : The name of the module}
                            {--step=1 : The number of migration steps to rollback}
                            {--pretend : Dump the SQL queries instead of running them}';

    protected $description = 'Rollback migrations for a specific Brick module';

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
            '--step'     => $this->option('step'),
        ];

        if ($this->option('pretend')) {
            $options['--pretend'] = true;
        }

        $this->components->info("Rolling back migrations for module [{$moduleName}]...");
        $this->call('migrate:rollback', $options);

        return self::SUCCESS;
    }
}
