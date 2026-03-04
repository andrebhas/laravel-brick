<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

class MakeActionCommand extends MakeFeatureComponentCommand
{
    protected $signature = 'brick:make-action {module} {feature?} {name?} {--force}';
    
    protected $description = 'Create a new Action class in the specified module and feature';

    protected function getStub(): string
    {
        return __DIR__ . '/../Stubs/feature/action.php.stub';
    }

    protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string
    {
        return "{$moduleNamespace}\\Features\\{$featureName}";
    }

    protected function getLegacyNamespace(string $moduleNamespace): string
    {
        return "{$moduleNamespace}\\Actions";
    }

    protected function getLegacyPath(): string
    {
        return "Actions";
    }

    protected function getClassSuffix(): string
    {
        return 'Action';
    }
}
