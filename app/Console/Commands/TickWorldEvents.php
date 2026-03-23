<?php

namespace App\Console\Commands;

use App\Services\WorldEventService;
use Illuminate\Console\Command;

class TickWorldEvents extends Command
{
    protected $signature = 'game:tick-world-events';

    protected $description = 'Expire old world events and seed new ones if needed.';

    public function handle(): int
    {
        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $service->tick();

        $this->info('World events tick executed.');

        return self::SUCCESS;
    }
}

