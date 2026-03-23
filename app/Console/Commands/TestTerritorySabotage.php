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

class TestTerritorySabotage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:territory-sabotage';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test sabotage reducing enemy territorial control';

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

        $unit57 = Faction::where('slug', 'unit57')->first();
        $c3r = Faction::where('slug', 'c3r')->first();

        if (! $unit57) {
            $this->error('Faction with slug unit57 not found.');

            return Command::FAILURE;
        }

        if (! $c3r) {
            $this->error('Faction with slug c3r not found.');

            return Command::FAILURE;
        }

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);

        // FASE 1: crear control Unit57
        $profile->faction_id = $unit57->id;
        $profile->save();

        $lat = 72.50779;
        $lng = 1.52109;

        $resultUnit57 = $scanner->scan($user->id, $lat, $lng, true);

        $missionsUnit57 = $resultUnit57['missions'] ?? [];
        $firstMissionUnit57 = $missionsUnit57[0] ?? null;

        if (! $firstMissionUnit57) {
            $this->error('No missions returned from world scan for Unit57.');

            return Command::FAILURE;
        }

        $missionUnit57 = Mission::find($firstMissionUnit57['id']);

        if (! $missionUnit57) {
            $this->error('Unit57 mission not found in database.');

            return Command::FAILURE;
        }

        if (! $missionUnit57->origin_cell_id) {
            $this->error('Unit57 mission has no origin_cell_id set.');

            return Command::FAILURE;
        }

        $cellId = (int) $missionUnit57->origin_cell_id;

        $assignmentUnit57 = MissionAssignment::assignToUser($missionUnit57->id, $user->id);

        if ($assignmentUnit57->status === 'completed') {
            $assignmentUnit57->status = 'assigned';
            $assignmentUnit57->completed_at = null;
            $assignmentUnit57->save();
        }

        $controlAfterUnit57Model = CellControl::getOrCreateForCell($cellId);

        $assignmentUnit57->markAsCompleted();

        $controlAfterUnit57Model->refresh();
        $control_after_unit57 = (int) $controlAfterUnit57Model->control_value;
        $controlling_faction_after_unit57 = $controlAfterUnit57Model->controlling_faction_id ?? null;

        // FASE 2: sabotaje C3R
        $profile->faction_id = $c3r->id;
        $profile->save();

        Mission::where('origin_cell_id', $cellId)
            ->orWhere('target_cell_id', $cellId)
            ->delete();

        $resultC3r = $scanner->scan($user->id, $lat, $lng, true);

        $missionsC3r = $resultC3r['missions'] ?? [];
        $firstMissionC3r = $missionsC3r[0] ?? null;

        if (! $firstMissionC3r) {
            $this->error('No missions returned from world scan for C3R.');

            return Command::FAILURE;
        }

        $missionC3r = Mission::find($firstMissionC3r['id']);

        if (! $missionC3r) {
            $this->error('C3R mission not found in database.');

            return Command::FAILURE;
        }

        $assignmentC3r = MissionAssignment::assignToUser($missionC3r->id, $user->id);

        if ($assignmentC3r->status === 'completed') {
            $assignmentC3r->status = 'assigned';
            $assignmentC3r->completed_at = null;
            $assignmentC3r->save();
        }

        $assignmentC3r->markAsCompleted();

        $controlAfterC3rModel = CellControl::getOrCreateForCell($cellId);
        $control_after_c3r = (int) $controlAfterC3rModel->control_value;
        $controlling_faction_after_c3r = $controlAfterC3rModel->controlling_faction_id ?? null;
        $controlling_faction_name_after_c3r = null;

        if ($controlling_faction_after_c3r) {
            $factionAfter = Faction::find($controlling_faction_after_c3r);
            $controlling_faction_name_after_c3r = $factionAfter ? $factionAfter->name : null;
        }

        $c3r_mission_title = $missionC3r->title;
        $c3r_mission_role = null;
        if (! empty($missionC3r->meta)) {
            $metaC3r = json_decode($missionC3r->meta, true);
            if (is_array($metaC3r) && isset($metaC3r['role']) && is_string($metaC3r['role'])) {
                $c3r_mission_role = $metaC3r['role'];
            }
        }

        $this->line('cell_id: ' . $cellId);
        $this->line('control_after_unit57: ' . $control_after_unit57);
        $this->line('controlling_faction_after_unit57: ' . ($controlling_faction_after_unit57 ?? 'null'));
        $this->line('c3r_mission_title: ' . $c3r_mission_title);
        $this->line('c3r_mission_role: ' . ($c3r_mission_role ?? 'null'));
        $this->line('control_after_c3r: ' . $control_after_c3r);
        $this->line('controlling_faction_after_c3r: ' . ($controlling_faction_after_c3r ?? 'null'));
        $this->line('controlling_faction_name_after_c3r: ' . ($controlling_faction_name_after_c3r ?? 'null'));

        return Command::SUCCESS;
    }
}

