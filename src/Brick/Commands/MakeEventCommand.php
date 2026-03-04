<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

class MakeEventCommand extends MakeFeatureComponentCommand
{
    protected $signature = 'brick:make-event {module} {feature?} {name?} {--force}';
    
    protected $description = 'Create a new Event class in the specified module and feature';

    protected function getStub(): string
    {
        return __DIR__ . '/../Stubs/feature/event.php.stub';
    }

    protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string
    {
        return "{$moduleNamespace}\\Features\\{$featureName}";
    }

    protected function getLegacyNamespace(string $moduleNamespace): string
    {
        return "{$moduleNamespace}\\Events";
    }

    protected function getLegacyPath(): string
    {
        return "Events";
    }

    protected function getClassSuffix(): string
    {
        return 'Event';
    }
}
