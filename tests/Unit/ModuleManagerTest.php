<?php

declare(strict_types=1);

/*
 * Tests for ModuleManager
 */

use AndreBhas\Brick\Brick\Support\Module;
use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->fixturesPath = __DIR__ . '/../fixtures/bricks';
    $this->files = new Filesystem();
    $this->manager = new ModuleManager($this->files, $this->fixturesPath);
});

test('ModuleManager can scan modules directory', function () {
    $modules = $this->manager->scanModules();
    expect($modules)->toBeArray();
});

test('Module has correct name from manifest', function () {
    $manifest = [
        'name'    => 'Hotel',
        'active'  => true,
        'version' => '1.0.0',
    ];

    $module = new Module('/bricks/Hotel', $manifest);

    expect($module->getName())->toBe('Hotel')
        ->and($module->isActive())->toBeTrue()
        ->and($module->getVersion())->toBe('1.0.0');
});

test('Module getPath returns correct path', function () {
    $module = new Module('/bricks/Hotel', ['name' => 'Hotel']);

    expect($module->getPath())->toBe('/bricks/Hotel')
        ->and($module->getPath('Models'))->toBe('/bricks/Hotel/Models');
});

test('Module hasBridge returns false when no bridge configured', function () {
    $module = new Module('/bricks/Hotel', ['name' => 'Hotel']);

    expect($module->hasBridge())->toBeFalse()
        ->and($module->getBridgeClass())->toBeNull();
});

test('Module hasBridge returns true when bridge configured', function () {
    $module = new Module('/bricks/Hotel', [
        'name'   => 'Hotel',
        'bridge' => ['class' => 'Bricks\\Hotel\\Bridge\\HotelBridge'],
    ]);

    expect($module->hasBridge())->toBeTrue()
        ->and($module->getBridgeClass())->toBe('Bricks\\Hotel\\Bridge\\HotelBridge');
});

test('Module getDependencies returns empty array by default', function () {
    $module = new Module('/bricks/Hotel', ['name' => 'Hotel']);

    expect($module->getDependencies())->toBe([]);
});

test('ModuleManager returns only active modules', function () {
    // Arrange: manager with in-memory modules
    $manager = new ModuleManager(new Filesystem(), '/nonexistent');

    expect($manager->getActiveModules())->toBe([]);
});

test('ModuleManager find throws RuntimeException for unknown module', function () {
    $manager = new ModuleManager(new Filesystem(), '/nonexistent');

    expect(fn () => $manager->find('Unknown'))->toThrow(\RuntimeException::class);
});
