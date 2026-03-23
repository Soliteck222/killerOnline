<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\User;
use Illuminate\Console\Command;

class TestCellControl extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:cell-control';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test territorial control impact from completed missions';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::where('email', 'test@example.com')->first();

        if (! $user) {
            $this->error('User with email test@example.com not found.');

            return Command::FAILURE;
        }

        $profile = AgentProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            $this->error('Agent profile for test user not found.');

            return Command::FAILURE;
        }

        $mission = Mission::query()->first();

        if (! $mission) {
            $this->error('No mission found.');

            return Command::FAILURE;
        }

        if (! $mission->origin_cell_id) {
            $this->error('Mission has no origin_cell_id set.');

            return Command::FAILURE;
        }

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);

        if ($assignment->status === 'completed') {
            $assignment->status = 'assigned';
            $assignment->completed_at = null;
            $assignment->save();
        }

        $controlBefore = CellControl::getOrCreateForCell((int) $mission->origin_cell_id);
        $beforeValue = (int) $controlBefore->control_value;

        $assignment->markAsCompleted();

        $controlAfter = CellControl::getOrCreateForCell((int) $mission->origin_cell_id);

        $this->line('cell_id: ' . $mission->origin_cell_id);
        $this->line('faction_id: ' . $profile->faction_id);
        $this->line('control_before: ' . $beforeValue);
        $this->line('control_after: ' . (int) $controlAfter->control_value);
        $this->line('controlling_faction_id: ' . ($controlAfter->controlling_faction_id ?? 'null'));

        $controllingName = null;
        if ($controlAfter->controlling_faction_id) {
            $faction = \App\Models\Faction::find($controlAfter->controlling_faction_id);
            $controllingName = $faction ? $faction->name : null;
        }

        $this->line('controlling_faction_name: ' . ($controllingName ?? 'null'));

        return Command::SUCCESS;
    }
}

