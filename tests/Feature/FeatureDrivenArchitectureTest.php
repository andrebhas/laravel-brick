<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

beforeEach(function () {
    // Clean up the fixtures directory before each test
    File::cleanDirectory(__DIR__ . '/../fixtures/bricks');
});

test('can create a module with feature-driven architecture', function () {
    $this->artisan('brick:make', [
        'name' => 'Hotel',
        '--features' => true,
        '--no-tests' => true,
    ])
    ->expectsQuestion('Deskripsi modul (opsional)', 'Test')
    ->expectsConfirmation('Buat jembatan (bridge)?', 'no')
    ->expectsConfirmation('Buat rute API?', 'no')
    ->expectsConfirmation('Buat rute web?', 'no')
    ->assertExitCode(0);

    // Verify directories
    $modulePath = __DIR__ . '/../fixtures/bricks/Hotel';
    
    expect(File::isDirectory($modulePath . '/Features'))->toBeTrue();
    expect(File::isDirectory($modulePath . '/Actions'))->toBeFalse();
    
    // Default structure should still exist
    expect(File::isDirectory($modulePath . '/Models'))->toBeTrue();
    expect(File::isDirectory($modulePath . '/Providers'))->toBeTrue();
});

test('can create a feature inside a module', function () {
    // Create base module first
    $this->artisan('brick:make', [
        'name' => 'Hotel',
        '--features' => true,
        '--no-tests' => true,
    ])
    ->expectsQuestion('Deskripsi modul (opsional)', '')
    ->expectsConfirmation('Buat jembatan (bridge)?', 'no')
    ->expectsConfirmation('Buat rute API?', 'no')
    ->expectsConfirmation('Buat rute web?', 'no')
    ->assertExitCode(0);

    $this->artisan('brick:make-feature', [
        'module' => 'Hotel',
        'name' => 'CreateHotel',
    ])->assertExitCode(0);

    $featurePath = __DIR__ . '/../fixtures/bricks/Hotel/Features/CreateHotel';

    expect(File::exists($featurePath . '/CreateHotelAction.php'))->toBeTrue();
    expect(File::exists($featurePath . '/CreateHotelRequest.php'))->toBeTrue();
    expect(File::exists($featurePath . '/CreateHotelResponse.php'))->toBeTrue();
    expect(File::exists(__DIR__ . '/../fixtures/bricks/Hotel/Features/CreateHotel/CreateHotelFeatureTest.php'))->toBeTrue();
});

test('can create granular feature components', function () {
    // Create base module
    $this->artisan('brick:make', [
        'name' => 'Hotel',
        '--features' => true,
        '--no-tests' => true,
    ])
    ->expectsQuestion('Deskripsi modul (opsional)', '')
    ->expectsConfirmation('Buat jembatan (bridge)?', 'no')
    ->expectsConfirmation('Buat rute API?', 'no')
    ->expectsConfirmation('Buat rute web?', 'no')
    ->assertExitCode(0);

    $this->artisan('brick:make-job', [
        'module' => 'Hotel',
        'feature' => 'SearchHotel',
        'name' => 'ProcessSearchJob'
    ])->assertExitCode(0);

    $jobPath = __DIR__ . '/../fixtures/bricks/Hotel/Features/SearchHotel/ProcessSearchJob.php';
    expect(File::exists($jobPath))->toBeTrue();
    $content = File::get($jobPath);
    expect($content)->toContain('namespace Bricks\Hotel\Features\SearchHotel;');
    expect($content)->toContain('class ProcessSearchJob implements ShouldQueue');
});

test('granular components fallback to default directories if feature is not provided', function () {
    // Create base module
    $this->artisan('brick:make', [
        'name' => 'Hotel',
        '--no-tests' => true,
    ])
    ->expectsQuestion('Deskripsi modul (opsional)', '')
    ->expectsConfirmation('Buat jembatan (bridge)?', 'no')
    ->expectsConfirmation('Buat rute API?', 'no')
    ->expectsConfirmation('Buat rute web?', 'no')
    ->expectsConfirmation('Gunakan struktur Feature-Driven?', 'no')
    ->assertExitCode(0);

    $this->artisan('brick:make-job', [
        'module' => 'Hotel',
        // 'feature' is omitted
        'name' => 'ProcessSearchJob'
    ])->assertExitCode(0);

    $jobPath = __DIR__ . '/../fixtures/bricks/Hotel/Jobs/ProcessSearchJob.php';
    expect(File::exists($jobPath))->toBeTrue();
    $content = File::get($jobPath);
    expect($content)->toContain('namespace Bricks\Hotel\Jobs;');
    expect($content)->toContain('class ProcessSearchJob implements ShouldQueue');
});
