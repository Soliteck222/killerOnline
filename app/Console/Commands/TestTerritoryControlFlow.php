<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\User;
use App\Services\WorldScanner;
use Illuminate\Console\Command;

class TestTerritoryControlFlow extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:territory-flow';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test territorial control flow with a fresh Unit57 procedural mission';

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

        $faction = Faction::where('slug', 'unit57')->first();

        if (! $faction) {
            $this->error('Faction with slug unit57 not found.');

            return Command::FAILURE;
        }

        $profile->faction_id = $faction->id;
        $profile->save();

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);

        $result = $scanner->scan($user->id, 62.50779, 1.52109, true);

        $missions = $result['missions'] ?? [];
        $firstMission = $missions[0] ?? null;

        if (! $firstMission) {
            $this->error('No missions returned from world scan.');

            return Command::FAILURE;
        }

        $mission = Mission::find($firstMission['id']);

        if (! $mission) {
            $this->error('Mission not found in database.');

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
        $controlBeforeValue = (int) $controlBefore->control_value;
        $controllingBefore = $controlBefore->controlling_faction_id ?? null;

        $assignment->markAsCompleted();

        $controlAfter = CellControl::getOrCreateForCell((int) $mission->origin_cell_id);

        $missionRole = null;
        if (! empty($mission->meta)) {
            $meta = json_decode($mission->meta, true);
            if (is_array($meta) && isset($meta['role']) && is_string($meta['role'])) {
                $missionRole = $meta['role'];
            }
        }

        $controllingAfter = $controlAfter->controlling_faction_id ?? null;
        $controllingNameAfter = null;

        if ($controllingAfter) {
            $controllingFaction = Faction::find($controllingAfter);
            $controllingNameAfter = $controllingFaction ? $controllingFaction->name : null;
        }

        $this->line('cell_id: ' . $mission->origin_cell_id);
        $this->line('mission_id: ' . $mission->id);
        $this->line('mission_title: ' . $mission->title);
        $this->line('mission_type: ' . $mission->type);
        $this->line('mission_role: ' . ($missionRole ?? 'null'));
        $this->line('agent_faction: ' . $faction->slug);
        $this->line('control_before: ' . $controlBeforeValue);
        $this->line('control_after: ' . (int) $controlAfter->control_value);
        $this->line('controlling_faction_before: ' . ($controllingBefore ?? 'null'));
        $this->line('controlling_faction_after: ' . ($controllingAfter ?? 'null'));
        $this->line('controlling_faction_name_after: ' . ($controllingNameAfter ?? 'null'));

        return Command::SUCCESS;
    }
}

