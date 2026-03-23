<?php

namespace App\Console\Commands;

use App\Services\FactionActivityService;
use Illuminate\Console\Command;

class SimulateFactionActivity extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'game:simulate-faction-activity';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run a minimal background faction activity simulation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        /** @var FactionActivityService $service */
        $service = app(FactionActivityService::class);

        $results = [];
        // Ejecutar pocas acciones para evitar spam.
        for ($i = 0; $i < 3; $i++) {
            $result = $service->simulateOnce();
            if (! $result) {
                break;
            }
            $results[] = $result;
        }

        if (empty($results)) {
            $this->info('No suitable cells or factions found for simulation.');

            return Command::SUCCESS;
        }

        foreach ($results as $r) {
            $this->line(sprintf(
                '[%s] attacker_faction_id=%d cell_id=%d before=%d after=%d alert_created=%s',
                $r['type'],
                $r['attacker_faction_id'],
                $r['target_cell_id'],
                $r['before_control'],
                $r['after_control'],
                $r['alert_created'] ? 'yes' : 'no'
            ));
        }

        return Command::SUCCESS;
    }
}

