<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

class MakeListenerCommand extends MakeFeatureComponentCommand
{
    protected $signature = 'brick:make-listener {module} {feature?} {name?} {--force}';
    
    protected $description = 'Create a new Listener class in the specified module and feature';

    protected function getStub(): string
    {
        return __DIR__ . '/../Stubs/feature/listener.php.stub';
    }

    protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string
    {
        return "{$moduleNamespace}\\Features\\{$featureName}";
    }

    protected function getLegacyNamespace(string $moduleNamespace): string
    {
        return "{$moduleNamespace}\\Listeners";
    }

    protected function getLegacyPath(): string
    {
        return "Listeners";
    }

    protected function getClassSuffix(): string
    {
        return 'Listener';
    }
}
