<?php

declare(strict_types=1);

namespace AndreBhas\Brick\Brick\Commands;

use AndreBhas\Brick\Brick\Bridge\CircuitBreaker;
use AndreBhas\Brick\Brick\Bridge\InternalGateway;
use AndreBhas\Brick\Brick\Support\ModuleManager;
use Illuminate\Console\Command;

/**
 * Display circuit breaker status for all registered bridges.
 */
class BridgeStatusCommand extends Command
{
    protected $signature = 'brick:bridge:status
                            {--reset= : Reset circuit breaker for a specific bridge}';

    protected $description = 'Display circuit breaker status for all bridges';

    public function __construct(
        protected readonly ModuleManager $manager,
        protected readonly InternalGateway $gateway,
        protected readonly CircuitBreaker $circuitBreaker,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if ($reset = $this->option('reset')) {
            $this->circuitBreaker->reset($reset);
            $this->components->info("Circuit breaker for [{$reset}] has been reset.");
            return self::SUCCESS;
        }

        $bridges = $this->gateway->getRegisteredBridges();

        if (empty($bridges)) {
            $this->components->warn('No bridges are currently registered.');
            return self::SUCCESS;
        }

        $rows = [];

        foreach ($bridges as $bridge) {
            $state    = $this->circuitBreaker->getState($bridge);
            $failures = $this->circuitBreaker->getFailures($bridge);

            $stateLabel = match ($state) {
                CircuitBreaker::STATE_CLOSED    => '<fg=green>● CLOSED</>',
                CircuitBreaker::STATE_OPEN      => '<fg=red>● OPEN</>',
                CircuitBreaker::STATE_HALF_OPEN => '<fg=yellow>● HALF-OPEN</>',
                default                         => $state,
            };

            $rows[] = [$bridge, $stateLabel, $failures];
        }

        $this->table(
            ['Bridge', 'Circuit State', 'Failure Count'],
            $rows,
        );

        return self::SUCCESS;
    }
}
