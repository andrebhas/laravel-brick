<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

class MakeJobCommand extends MakeFeatureComponentCommand
{
    protected $signature = 'brick:make-job {module} {feature?} {name?} {--force}';
    
    protected $description = 'Create a new Job class in the specified module and feature';

    protected function getStub(): string
    {
        return __DIR__ . '/../Stubs/feature/job.php.stub';
    }

    protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string
    {
        return "{$moduleNamespace}\\Features\\{$featureName}";
    }

    protected function getLegacyNamespace(string $moduleNamespace): string
    {
        return "{$moduleNamespace}\\Jobs";
    }

    protected function getLegacyPath(): string
    {
        return "Jobs";
    }

    protected function getClassSuffix(): string
    {
        return 'Job';
    }
}
