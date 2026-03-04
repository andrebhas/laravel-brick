<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Interactive command to scaffold a new module (brick).
 */
class MakeModuleCommand extends Command
{
    protected $signature = 'brick:make
                            {name? : The name of the module (PascalCase)}
                            {--description= : Module description}
                            {--module-version=1.0.0 : Module version}
                            {--with-bridge : Generate a bridge class}
                            {--with-api : Generate API routes}
                            {--with-web : Generate web routes}
                            {--with-tests : Generate Pest test scaffolding}
                            {--no-tests : Skip generating test scaffolding}
                            {--features : Use Feature-Driven architecture}
                            {--force : Overwrite existing module}';

    protected $description = 'Create a new Brick module with standard structure';

    public function __construct(
        protected readonly Filesystem $files,
        protected readonly ModuleManager $manager,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = $this->argument('name');

        if (! $name) {
            $name = $this->ask('Nama modul');
        }

        $name = $this->normalizeName($name);

        if (! $name) {
            $this->error('Module name cannot be empty.');
            return self::FAILURE;
        }

        // Check existing
        $modulePath = config('brick.modules_path') . DIRECTORY_SEPARATOR . $name;

        if ($this->files->isDirectory($modulePath) && ! $this->option('force')) {
            $this->error("Module [{$name}] already exists. Use --force to overwrite.");
            return self::FAILURE;
        }

        // Interactive prompts
        $description = $this->option('description') ?? $this->ask('Deskripsi modul (opsional)', '');
        $version     = $this->option('module-version') ?? $this->ask('Versi modul', '1.0.0');

        $withBridge = $this->option('with-bridge')
            || $this->confirm('Buat jembatan (bridge)?', false);

        $withApi = $this->option('with-api')
            || $this->confirm('Buat rute API?', false);

        $withWeb = $this->option('with-web')
            || $this->confirm('Buat rute web?', false);

        $withTests = ! $this->option('no-tests')
            && ($this->option('with-tests') || $this->confirm('Buat tes (Pest)?', true));

        $isFeatureDriven = $this->option('features')
            || $this->confirm('Gunakan struktur Feature-Driven?', false);

        $this->info('Membuat modul...');

        // Create directories
        $this->createDirectories($modulePath, $name, $withBridge, $withApi, $withWeb, $withTests, $isFeatureDriven);

        // Create files from stubs
        $this->createModuleJson($modulePath, $name, $description, $version, $withBridge);
        $this->createProviderFromStub($modulePath, $name);
        
        if (! $isFeatureDriven) {
            $this->createActionFromStub($modulePath, $name);
        }
        $this->createModelFromStub($modulePath, $name);
        $this->createRepositoriesFromStub($modulePath, $name);
        $this->createServiceFromStub($modulePath, $name);
        $this->createConfigFromStub($modulePath, $name);
        $this->createMigrationFromStub($modulePath, $name);
        $this->createSeederFromStub($modulePath, $name);

        if ($withApi) {
            $this->createApiRouteFromStub($modulePath, $name);
            if (! $isFeatureDriven) {
                $this->createControllerFromStub($modulePath, $name);
                $this->createRequestFromStub($modulePath, $name);
            }
        }

        if ($withWeb) {
            $this->createWebRouteFromStub($modulePath, $name);
        }

        if ($withBridge) {
            $this->createBridgeFromStub($modulePath, $name);
        }

        if ($withTests) {
            $this->createTestsFromStub($modulePath, $name, $isFeatureDriven);
        }

        $this->createReadme($modulePath, $name, $description, $version);

        // Flush manager cache so subsequent commands can discover this new module
        $this->manager->flush();

        $this->components->info("Module [{$name}] created successfully at [{$modulePath}]");
        $this->newLine();
        $this->line("Next steps:");
        $this->line("  1. Register the module's namespace in composer.json autoload or use a discovery strategy");
        $this->line("  2. Activate: <comment>php artisan brick:enable {$name}</comment>");

        return self::SUCCESS;
    }

    protected function normalizeName(string $name): string
    {
        return ucfirst(str_replace(['-', '_', ' '], '', $name));
    }

    protected function createDirectories(
        string $modulePath,
        string $name,
        bool $withBridge,
        bool $withApi,
        bool $withWeb,
        bool $withTests,
        bool $isFeatureDriven,
    ): void {
        $dirs = [
            $isFeatureDriven ? 'Features' : 'Actions',
            'Models',
            'Repositories',
            'Services',
            'Providers',
            'Database/Migrations',
            'Database/Seeders',
            'Config',
            'Resources/views',
            'Resources/lang',
            'Resources/assets',
        ];

        if ($withBridge) {
            $dirs[] = 'Bridge';
        }

        if ($withApi || $withWeb) {
            $dirs[] = 'Http/Controllers';
            $dirs[] = 'Http/Requests';
        }

        if ($withApi) {
            $dirs[] = 'Routes';
        }
        if ($withWeb && ! in_array('Routes', $dirs, true)) {
            $dirs[] = 'Routes';
        }

        if ($withTests) {
            $dirs[] = $isFeatureDriven ? 'tests/Feature/Features' : 'tests/Feature/Actions';
            $dirs[] = 'tests/Unit';
        }

        foreach ($dirs as $dir) {
            $this->files->makeDirectory($modulePath . '/' . $dir, 0755, true, true);
        }
    }

    protected function createModuleJson(
        string $modulePath,
        string $name,
        string $description,
        string $version,
        bool $withBridge,
    ): void {
        $stubPath = __DIR__ . '/../Stubs/module/module.json.stub';
        $stub = $this->files->get($stubPath);

        $bridgeClass = $withBridge ? "Bricks\\{$name}\\Bridge\\{$name}Bridge" : '';

        $content = strtr($stub, [
            '{{ name }}'        => $name,
            '{{ description }}' => $description,
            '{{ version }}'     => $version,
            '{{ namespace }}'   => addslashes("Bricks\\{$name}"),
            '{{ bridge_class }}' => addslashes($bridgeClass),
            '{{ date }}'        => now()->toDateString(),
        ]);

        $this->files->put($modulePath . '/module.json', $content);
    }

    protected function createFromStub(string $stubRelPath, string $targetPath, array $replacements): void
    {
        $stubPath = __DIR__ . '/../Stubs/' . $stubRelPath;

        if (! $this->files->exists($stubPath)) {
            return;
        }

        $stub = $this->files->get($stubPath);
        $content = strtr($stub, $replacements);

        $this->files->ensureDirectoryExists(dirname($targetPath));
        $this->files->put($targetPath, $content);
    }

    protected function getCommonReplacements(string $name): array
    {
        return [
            '{{ module }}'     => $name,
            '{{ namespace }}'  => "Bricks\\{$name}",
            '{{ class }}'      => $name,
            '{{ date }}'       => now()->toDateString(),
        ];
    }

    protected function createProviderFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Providers/ServiceProvider.php.stub',
            "{$modulePath}/Providers/{$name}ServiceProvider.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createActionFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Actions/CreateAction.php.stub',
            "{$modulePath}/Actions/Create{$name}Action.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createModelFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Models/Model.php.stub',
            "{$modulePath}/Models/{$name}.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createRepositoriesFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Repositories/RepositoryInterface.php.stub',
            "{$modulePath}/Repositories/{$name}RepositoryInterface.php",
            $this->getCommonReplacements($name),
        );

        $this->createFromStub(
            'module/Repositories/EloquentRepository.php.stub',
            "{$modulePath}/Repositories/Eloquent{$name}Repository.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createServiceFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Services/Service.php.stub',
            "{$modulePath}/Services/{$name}Service.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createConfigFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Config/config.php.stub',
            "{$modulePath}/Config/config.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createMigrationFromStub(string $modulePath, string $name): void
    {
        $table = strtolower($name) . 's';
        $timestamp = now()->format('Y_m_d_His');
        $this->createFromStub(
            'module/Database/Migrations/migration.php.stub',
            "{$modulePath}/Database/Migrations/{$timestamp}_create_{$table}_table.php",
            array_merge($this->getCommonReplacements($name), ['{{ table }}' => $table]),
        );
    }

    protected function createSeederFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Database/Seeders/Seeder.php.stub',
            "{$modulePath}/Database/Seeders/{$name}Seeder.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createApiRouteFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Routes/api.php.stub',
            "{$modulePath}/Routes/api.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createWebRouteFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Routes/web.php.stub',
            "{$modulePath}/Routes/web.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createControllerFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Http/Controllers/Controller.php.stub',
            "{$modulePath}/Http/Controllers/{$name}Controller.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createRequestFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'module/Http/Requests/Request.php.stub',
            "{$modulePath}/Http/Requests/Create{$name}Request.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createBridgeFromStub(string $modulePath, string $name): void
    {
        $this->createFromStub(
            'bridge/bridge.php.stub',
            "{$modulePath}/Bridge/{$name}Bridge.php",
            $this->getCommonReplacements($name),
        );
    }

    protected function createTestsFromStub(string $modulePath, string $name, bool $isFeatureDriven): void
    {
        $this->createFromStub(
            'module/tests/Pest.php.stub',
            "{$modulePath}/tests/Pest.php",
            $this->getCommonReplacements($name),
        );

        if (! $isFeatureDriven) {
            $this->createFromStub(
                'module/tests/Feature/Actions/CreateActionTest.php.stub',
                "{$modulePath}/tests/Feature/Actions/Create{$name}ActionTest.php",
                $this->getCommonReplacements($name),
            );
        }
    }

    protected function createReadme(
        string $modulePath,
        string $name,
        string $description,
        string $version,
    ): void {
        $author = trim(shell_exec('git config user.name 2>/dev/null') ?? '');

        $this->createFromStub(
            'module/README.md.stub',
            "{$modulePath}/README.md",
            array_merge($this->getCommonReplacements($name), [
                '{{ description }}' => $description ?: "Module {$name}",
                '{{ version }}'     => $version,
                '{{ author }}'      => $author ?: 'Unknown',
            ]),
        );
    }
}
