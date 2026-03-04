<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Providers;

use AndreBhas\Brick\Brick\Commands\BridgeStatusCommand;
use AndreBhas\Brick\Brick\Commands\DisableModuleCommand;
use AndreBhas\Brick\Brick\Commands\EnableModuleCommand;
use AndreBhas\Brick\Brick\Commands\MakeBridgeCommand;
use AndreBhas\Brick\Brick\Commands\MakeModuleCommand;
use AndreBhas\Brick\Brick\Commands\MakeFeatureCommand;
use AndreBhas\Brick\Brick\Commands\MakeDtoCommand;
use AndreBhas\Brick\Brick\Commands\MakeActionCommand;
use AndreBhas\Brick\Brick\Commands\MakeRequestCommand;
use AndreBhas\Brick\Brick\Commands\MakeResponseCommand;
use AndreBhas\Brick\Brick\Commands\MakeJobCommand;
use AndreBhas\Brick\Brick\Commands\MakeEventCommand;
use AndreBhas\Brick\Brick\Commands\MakeListenerCommand;
use AndreBhas\Brick\Brick\Commands\MakeTestCommand;
use AndreBhas\Brick\Brick\Commands\MigrateModuleCommand;
use AndreBhas\Brick\Brick\Commands\PublishAssetsCommand;
use AndreBhas\Brick\Brick\Commands\RefreshModuleCommand;
use AndreBhas\Brick\Brick\Commands\RollbackModuleCommand;
use AndreBhas\Brick\Brick\Commands\SeedModuleCommand;
use AndreBhas\Brick\Brick\Support\Module;
use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;

/**
 * The main service provider for the Brick package.
 *
 * Responsibilities:
 *   - Publishing config/stubs
 *   - Binding ModuleManager
 *   - Booting active modules (routes, views, translations, migrations)
 *   - Registering all Artisan commands
 */
class BrickServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../../config/brick.php',
            'brick',
        );

        $this->registerModuleManager();

        // Register bridge subsystem
        $this->app->register(BridgeServiceProvider::class);
    }

    public function boot(): void
    {
        $this->publishPackageResources();

        if ($this->app->runningInConsole()) {
            $this->registerCommands();
        }

        $this->bootActiveModules();
    }

    protected function registerModuleManager(): void
    {
        $this->app->singleton(ModuleManager::class, function ($app) {
            return new ModuleManager(
                files: $app->make(Filesystem::class),
                modulesPath: config('brick.modules_path', base_path('bricks')),
            );
        });

        $this->app->alias(ModuleManager::class, 'brick.modules');
    }

    protected function publishPackageResources(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        // Publish config
        $this->publishes([
            __DIR__ . '/../../../config/brick.php' => config_path('brick.php'),
        ], 'brick-config');

        // Publish stubs (so developers can customise them)
        $this->publishes([
            __DIR__ . '/../Stubs' => base_path('stubs/brick'),
        ], 'brick-stubs');
    }

    protected function registerCommands(): void
    {
        $this->commands([
            MakeModuleCommand::class,
            MakeFeatureCommand::class,
            MakeDtoCommand::class,
            MakeActionCommand::class,
            MakeRequestCommand::class,
            MakeResponseCommand::class,
            MakeJobCommand::class,
            MakeEventCommand::class,
            MakeListenerCommand::class,
            MakeBridgeCommand::class,
            MakeTestCommand::class,
            BridgeStatusCommand::class,
            EnableModuleCommand::class,
            DisableModuleCommand::class,
            PublishAssetsCommand::class,
            MigrateModuleCommand::class,
            RollbackModuleCommand::class,
            RefreshModuleCommand::class,
            SeedModuleCommand::class,
        ]);
    }

    /**
     * Boot each active module: load routes, views, translations, and migrations.
     */
    protected function bootActiveModules(): void
    {
        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        foreach ($manager->getActiveModules() as $module) {
            $this->bootModule($module);
        }
    }

    protected function bootModule(Module $module): void
    {
        // Load module config
        $configFile = $module->getPath('Config/config.php');
        if (file_exists($configFile)) {
            $this->mergeConfigFrom($configFile, 'module_' . strtolower($module->getName()));
        }

        // Load views
        $viewsPath = $module->getPath('Resources/views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, strtolower($module->getName()));
        }

        // Load translations
        $langPath = $module->getPath('Resources/lang');
        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, strtolower($module->getName()));
        }

        // Load migrations
        $migrationsPath = $module->getPath('Database/Migrations');
        if (is_dir($migrationsPath)) {
            $this->loadMigrationsFrom($migrationsPath);
        }

        // Load API routes
        $apiRoutesPath = $module->getPath('Routes/api.php');
        if (file_exists($apiRoutesPath)) {
            $this->loadRoutesFrom($apiRoutesPath);
        }

        // Load web routes
        $webRoutesPath = $module->getPath('Routes/web.php');
        if (file_exists($webRoutesPath)) {
            $this->loadRoutesFrom($webRoutesPath);
        }

        // Boot the module's own service provider if it exists
        $providerClass = $module->getNamespace() . '\\Providers\\' . $module->getName() . 'ServiceProvider';
        if (class_exists($providerClass)) {
            $this->app->register($providerClass);
        }
    }
}
