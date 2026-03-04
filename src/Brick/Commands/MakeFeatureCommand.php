<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class MakeFeatureCommand extends Command
{
    protected $signature = 'brick:make-feature {module} {name} 
                            {--with-job : Add a Job component}
                            {--with-event : Add an Event component}
                            {--with-listener : Add a Listener component}
                            {--force : Overwrite existing feature components}';

    protected $description = 'Create a new feature within a module';

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $module = $this->argument('module');
        $feature = $this->argument('name');

        try {
            $this->manager->find($module);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Creating feature [{$feature}] in module [{$module}]...");

        $options = [];
        if ($this->option('force')) {
            $options['--force'] = true;
        }

        try {
            // Standard feature components
            $this->call('brick:make-action', array_merge(['module' => $module, 'feature' => $feature, 'name' => $feature], $options));
            $this->call('brick:make-request', array_merge(['module' => $module, 'feature' => $feature, 'name' => $feature], $options));
            $this->call('brick:make-response', array_merge(['module' => $module, 'feature' => $feature, 'name' => $feature], $options));

            // Optional feature components
            if ($this->option('with-job')) {
                $this->call('brick:make-job', array_merge(['module' => $module, 'feature' => $feature, 'name' => $feature], $options));
            }

            if ($this->option('with-event')) {
                $this->call('brick:make-event', array_merge(['module' => $module, 'feature' => $feature, 'name' => $feature], $options));
            }

            if ($this->option('with-listener')) {
                $this->call('brick:make-listener', array_merge(['module' => $module, 'feature' => $feature, 'name' => $feature], $options));
            }

            // Test
            $this->call('brick:make-test', array_merge(['module' => $module, 'feature' => $feature, 'name' => "{$feature}Feature"], ['--type' => 'feature']));
        } catch (\Throwable $e) {
            dd("Inner Command Failed: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return self::FAILURE;
        }

        $this->info("Feature [{$feature}] successfully created!");

        return self::SUCCESS;
    }
}
