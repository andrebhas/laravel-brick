<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Bridge\Jobs;

use AndreBhas\Brick\Brick\Bridge\InternalGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Queued job for asynchronous bridge calls.
 *
 * Dispatched by InternalGateway::callAsync() and stores the result
 * (or exception) in the cache under the job's unique ID.
 */
class BridgeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<int, mixed>  $args
     */
    public function __construct(
        public readonly string $jobId,
        public readonly string $bridge,
        public readonly string $method,
        public readonly array $args,
        public readonly int $ttl = 3600,
    ) {}

    /**
     * Execute the job: perform the bridge call and store the result.
     */
    public function handle(InternalGateway $gateway, CacheRepository $cache): void
    {
        try {
            $result = $gateway->callInternal($this->bridge, $this->method, ...$this->args);

            $cache->put($this->resultKey(), [
                'status' => 'success',
                'result' => $result,
                'completed_at' => now()->toIso8601String(),
            ], $this->ttl);
        } catch (Throwable $e) {
            $cache->put($this->resultKey(), [
                'status'    => 'failed',
                'error'     => $e->getMessage(),
                'exception' => get_class($e),
                'completed_at' => now()->toIso8601String(),
            ], $this->ttl);
        }
    }

    /**
     * Build the cache key for storing this job's result.
     */
    public function resultKey(): string
    {
        return 'brick_async_' . $this->jobId;
    }
}
