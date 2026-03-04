<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Generate a Pest test file for a module.
 */
class MakeTestCommand extends Command
{
    protected $signature = 'brick:make-test
                            {module : The name of the module}
                            {feature? : The name of the feature (optional)}
                            {name? : The name of the test class}
                            {--type=feature : Test type (feature or unit)}';

    protected $description = 'Generate a Pest test file for a module or a specific feature';

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $moduleName = $this->argument('module');
        $featureName = $this->argument('feature');
        $testName = $this->argument('name');

        // Allow 'name' to be captured from 'feature' if 'name' is missing
        if (! $testName && $featureName) {
            $testName = $featureName;
            $featureName = null;
        }

        if (! $testName && ! $featureName) {
            $this->error("Test name must be provided.");
            return self::FAILURE;
        }

        $type = strtolower($this->option('type'));

        if (! in_array($type, ['feature', 'unit'], true)) {
            $this->error("Type must be 'feature' or 'unit'.");
            return self::FAILURE;
        }

        try {
            $module = $this->manager->find($moduleName);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $typeDir  = ucfirst($type);
        $fileName = str_ends_with($testName, 'Test') ? $testName : $testName . 'Test';
        
        if ($featureName) {
            // Place inside Features directory
            $testPath = $module->getPath("Features/{$featureName}/{$fileName}.php");
        } else {
            // Default placement
            $testPath = $module->getPath("tests/{$typeDir}/{$fileName}.php");
        }

        if ($this->files->exists($testPath)) {
            $this->error("Test [{$fileName}] already exists at {$testPath}.");
            return self::FAILURE;
        }

        $this->files->ensureDirectoryExists(dirname($testPath));

        // Use standard Pest test stub
        $stub = <<<PHP
<?php

declare(strict_types=1);

test('{$testName} example test', function () {
    expect(true)->toBeTrue();
});
PHP;

        $this->files->put($testPath, $stub);

        $this->components->info("Test [{$fileName}] created at [{$testPath}]");

        return self::SUCCESS;
    }
}
