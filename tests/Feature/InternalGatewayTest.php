<?php

declare(strict_types=1);

/*
 * Feature tests for InternalGateway
 */

use AndreBhas\Brick\Brick\Bridge\Contracts\Bridgeable;
use AndreBhas\Brick\Brick\Bridge\InternalGateway;
use AndreBhas\Brick\Brick\Testing\BridgeFake;
use AndreBhas\Brick\Brick\Testing\CircuitBreakerFake;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;

// Helper: Create an in-memory gateway
function makeGateway(): InternalGateway
{
    $container = Container::getInstance();
    $cache = new Repository(new ArrayStore());
    $queue = app('queue');

    return new InternalGateway(
        container: $container,
        cache: $cache,
        queue: $queue,
        middlewares: [],
    );
}

// Helper fake bridge
class TestBridge implements Bridgeable
{
    public static function getBridgeName(): string
    {
        return 'TestBridge';
    }

    public static function getExposedMethods(): array
    {
        return ['greet', 'add'];
    }

    public function greet(string $name): string
    {
        return "Hello, {$name}!";
    }

    public function add(int $a, int $b): int
    {
        return $a + $b;
    }
}

test('InternalGateway can register and call a bridge', function () {
    $gateway = makeGateway();
    $gateway->register(TestBridge::class);

    $result = $gateway->call('TestBridge', 'greet', 'World');

    expect($result)->toBe('Hello, World!');
});

test('InternalGateway can call bridge with multiple args', function () {
    $gateway = makeGateway();
    $gateway->register(TestBridge::class);

    $result = $gateway->call('TestBridge', 'add', 3, 7);

    expect($result)->toBe(10);
});

test('InternalGateway throws when calling unexposed method', function () {
    $gateway = makeGateway();
    $gateway->register(TestBridge::class);

    expect(fn () => $gateway->call('TestBridge', 'privateMethod'))
        ->toThrow(\RuntimeException::class, 'not exposed');
});

test('InternalGateway throws when bridge not registered', function () {
    $gateway = makeGateway();

    expect(fn () => $gateway->call('Unknown', 'greet', 'World'))
        ->toThrow(\RuntimeException::class, 'not registered');
});

test('BridgeFake records calls and returns fake values', function () {
    $fake = new BridgeFake(
        container: app(),
        cache: new Repository(new ArrayStore()),
        queue: app('queue'),
    );

    $fake->shouldReceive('Hotel', 'getById', fn ($id) => ['id' => $id, 'name' => 'Test Hotel']);

    $result = $fake->call('Hotel', 'getById', 42);

    expect($result)->toBe(['id' => 42, 'name' => 'Test Hotel']);

    $fake->assertCalled('Hotel', 'getById', 1);
    $fake->assertNotCalled('Hotel', 'delete');
});

test('CircuitBreakerFake can simulate open circuit', function () {
    $fake = new CircuitBreakerFake();
    $fake->forceOpen('Hotel');

    expect($fake->isAvailable('Hotel'))->toBeFalse()
        ->and($fake->getState('Hotel'))->toBe(\AndreBhas\Brick\Brick\Bridge\CircuitBreaker::STATE_OPEN);
});
