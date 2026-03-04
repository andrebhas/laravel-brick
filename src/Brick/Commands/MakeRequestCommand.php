<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

class MakeRequestCommand extends MakeFeatureComponentCommand
{
    protected $signature = 'brick:make-request {module} {feature?} {name?} {--force}';
    
    protected $description = 'Create a new Form Request class in the specified module and feature';

    protected function getStub(): string
    {
        return __DIR__ . '/../Stubs/feature/request.php.stub';
    }

    protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string
    {
        return "{$moduleNamespace}\\Features\\{$featureName}";
    }

    protected function getLegacyNamespace(string $moduleNamespace): string
    {
        return "{$moduleNamespace}\\Http\\Requests";
    }

    protected function getLegacyPath(): string
    {
        return "Http/Requests";
    }

    protected function getClassSuffix(): string
    {
        return 'Request';
    }
}
