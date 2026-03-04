<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Testing;

use AndreBhas\Brick\Brick\Bridge\Contracts\Bridgeable;
use AndreBhas\Brick\Brick\Bridge\InternalGateway;
use Closure;
use PHPUnit\Framework\Assert;

/**
 * Test fake for the InternalGateway.
 *
 * Use this in your Pest/PHPUnit tests to intercept and mock bridge calls
 * without actually resolving real bridge implementations.
 *
 * Usage:
 *   $fake = BridgeFake::make();
 *   $fake->shouldReceive('Hotel', 'getById', fn($id) => ['id' => $id, 'name' => 'Test Hotel']);
 *   app()->instance(InternalGateway::class, $fake);
 */
class BridgeFake extends InternalGateway
{
    /**
     * @var array<string, array<string, Closure|mixed>>
     */
    protected array $fakes = [];

    /**
     * @var array<int, array{bridge: string, method: string, args: array<int, mixed>}>
     */
    protected array $calls = [];

    /**
     * @var array<int, array{bridge: string, method: string, args: array<int, mixed>}>
     */
    protected array $asyncCalls = [];

    /**
     * Register a fake return value or handler for a bridge method.
     *
     * @param  Closure|mixed  $handler  A closure receiving the args, or a static value
     */
    public function shouldReceive(string $bridge, string $method, mixed $handler): static
    {
        $this->fakes[$bridge][$method] = $handler;

        return $this;
    }

    /**
     * Simulate a synchronous bridge call using the fake registry.
     */
    public function call(string $bridge, string $method, mixed ...$args): mixed
    {
        $this->calls[] = compact('bridge', 'method', 'args');

        if (isset($this->fakes[$bridge][$method])) {
            $handler = $this->fakes[$bridge][$method];
            return $handler instanceof Closure ? $handler(...$args) : $handler;
        }

        return null;
    }

    /**
     * Simulate an asynchronous bridge call - records the call and returns a predictable ID.
     */
    public function callAsync(string $bridge, string $method, mixed ...$args): string
    {
        $args = func_get_args();
        [$bridge, $method] = [$args[0], $args[1]];
        $args = array_slice($args, 2);

        $this->asyncCalls[] = compact('bridge', 'method', 'args');

        return 'fake_job_' . $bridge . '_' . $method . '_' . count($this->asyncCalls);
    }

    /**
     * Assert that a specific bridge method was called.
     */
    public function assertCalled(string $bridge, string $method, ?int $times = null): void
    {
        $matched = array_filter(
            $this->calls,
            fn ($call) => $call['bridge'] === $bridge && $call['method'] === $method,
        );

        if ($times !== null) {
            Assert::assertCount(
                $times,
                $matched,
                "Expected [{$bridge}::{$method}] to be called {$times} time(s), but was called " . count($matched) . " time(s).",
            );
        } else {
            Assert::assertNotEmpty(
                $matched,
                "Expected [{$bridge}::{$method}] to be called at least once, but it was never called.",
            );
        }
    }

    /**
     * Assert that a specific bridge method was NOT called.
     */
    public function assertNotCalled(string $bridge, string $method): void
    {
        $matched = array_filter(
            $this->calls,
            fn ($call) => $call['bridge'] === $bridge && $call['method'] === $method,
        );

        Assert::assertEmpty(
            $matched,
            "Expected [{$bridge}::{$method}] to NOT be called, but it was called " . count($matched) . " time(s).",
        );
    }

    /**
     * Assert that no bridge calls were made at all.
     */
    public function assertNothingCalled(): void
    {
        Assert::assertEmpty($this->calls, 'Expected no bridge calls, but some were made.');
    }

    /**
     * Get all recorded synchronous calls.
     *
     * @return array<int, array{bridge: string, method: string, args: array<int, mixed>}>
     */
    public function getCalls(): array
    {
        return $this->calls;
    }

    /**
     * Get all recorded async calls.
     *
     * @return array<int, array{bridge: string, method: string, args: array<int, mixed>}>
     */
    public function getAsyncCalls(): array
    {
        return $this->asyncCalls;
    }
}
