<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

class MakeResponseCommand extends MakeFeatureComponentCommand
{
    protected $signature = 'brick:make-response {module} {feature?} {name?} {--force}';
    
    protected $description = 'Create a new API Resource/Response class in the specified module and feature';

    protected function getStub(): string
    {
        return __DIR__ . '/../Stubs/feature/response.php.stub';
    }

    protected function getDefaultNamespace(string $moduleNamespace, string $featureName): string
    {
        return "{$moduleNamespace}\\Features\\{$featureName}";
    }

    protected function getLegacyNamespace(string $moduleNamespace): string
    {
        return "{$moduleNamespace}\\Http\\Responses";
    }

    protected function getLegacyPath(): string
    {
        return "Http/Responses";
    }

    protected function getClassSuffix(): string
    {
        return 'Response';
    }
}
