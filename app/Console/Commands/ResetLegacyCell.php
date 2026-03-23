<?php

namespace App\Console\Commands;

use App\Models\Mission;
use App\Models\MissionAssignment;
use Illuminate\Console\Command;

class ResetLegacyCell extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reset:legacy-cell {cellId}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove legacy missions and assignments for a cell so it can regenerate procedural content';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cellId = (int) $this->argument('cellId');

        if ($cellId <= 0) {
            $this->error('Invalid cellId argument.');

            return Command::FAILURE;
        }

        $missions = Mission::where('origin_cell_id', $cellId)
            ->orWhere('target_cell_id', $cellId)
            ->get();

        if ($missions->isEmpty()) {
            $this->line('cell_id: ' . $cellId);
            $this->line('deleted_assignments: 0');
            $this->line('deleted_missions: 0');

            return Command::SUCCESS;
        }

        $missionIds = $missions->pluck('id')->all();

        $deletedAssignments = 0;
        if (! empty($missionIds)) {
            $deletedAssignments = MissionAssignment::whereIn('mission_id', $missionIds)->delete();
        }

        $deletedMissions = Mission::whereIn('id', $missionIds)->delete();

        $this->line('cell_id: ' . $cellId);
        $this->line('deleted_assignments: ' . $deletedAssignments);
        $this->line('deleted_missions: ' . $deletedMissions);

        return Command::SUCCESS;
    }
}

