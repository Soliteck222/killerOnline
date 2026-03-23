<?php

namespace App\Console\Commands;

use App\Models\Mission;
use App\Models\PointOfInterest;
use Illuminate\Console\Command;

class ResetCellContent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reset:cell-content {cellId}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete procedural content for a given cell';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cellId = (int) $this->argument('cellId');

        $missionsDeleted = Mission::query()
            ->where('origin_cell_id', $cellId)
            ->orWhere('target_cell_id', $cellId)
            ->delete();

        $proceduralSlug = 'procedural-drop-' . $cellId;

        $poisDeleted = PointOfInterest::query()
            ->where('cell_id', $cellId)
            ->where('slug', $proceduralSlug)
            ->delete();

        $this->line(sprintf('Missions deleted: %d', $missionsDeleted));
        $this->line(sprintf('POIs deleted: %d', $poisDeleted));

        return Command::SUCCESS;
    }
}

