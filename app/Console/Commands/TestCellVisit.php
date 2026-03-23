<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestCellVisit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:cell-visit';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test recording a cell visit';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = \App\Models\User::first();

        if (! $user) {
            $this->error('No users found');

            return self::FAILURE;
        }

        $visit = \App\Models\CellVisit::recordVisit($user->id, 42.5077900, 1.5210900, 200);

        $this->info('visit_id: ' . $visit->id);
        $this->info('user_id: ' . $visit->user_id);
        $this->info('cell_id: ' . $visit->cell_id);
        $this->info('lat: ' . $visit->lat);
        $this->info('lng: ' . $visit->lng);
        $this->info('visited_at: ' . $visit->visited_at);
        $this->info('source: ' . $visit->source);

        return self::SUCCESS;
    }
}

