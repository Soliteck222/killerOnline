<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\IntelAlert;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\User;
use App\Services\IntelAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntelAlertsFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'test-cell-1';
        $cell->grid_x = 1;
        $cell->grid_y = 1;
        $cell->size_m = 200;
        $cell->center_lat = 0;
        $cell->center_lng = 0;
        $cell->min_lat = 0;
        $cell->max_lat = 0;
        $cell->min_lng = 0;
        $cell->max_lng = 0;
        $cell->save();

        return $cell;
    }

    public function test_creates_alert_and_response_mission_for_hostile_sabotage_and_dedupes(): void
    {
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $user = User::create([
            'name' => 'Tester',
            'email' => 'tester@example.com',
            'password' => bcrypt('password'),
        ]);

        $profile = AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $attacker->id,
            'codename' => 'TEST-AGENT',
            'energy' => 100,
        ]);

        $cell = $this->makeCell();
        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 80,
        ]);

        /** @var IntelAlertService $service */
        $service = app(IntelAlertService::class);

        $created = $service->createSabotageAlert($cell->id, $user->id, $attacker->id, $defender->id);
        $this->assertNotNull($created);
        $this->assertSame(1, IntelAlert::count());

        $mission = $service->createResponseMissionIfNeeded($cell->id, $defender->id, $attacker->id);
        $this->assertNotNull($mission);
        $this->assertSame(1, Mission::count());

        // Immediate retry should dedupe both alert + mission.
        $created2 = $service->createSabotageAlert($cell->id, $user->id, $attacker->id, $defender->id);
        $mission2 = $service->createResponseMissionIfNeeded($cell->id, $defender->id, $attacker->id);
        $this->assertNull($created2);
        $this->assertNull($mission2);
        $this->assertSame(1, IntelAlert::count());
        $this->assertSame(1, Mission::count());
    }

    public function test_mission_completion_triggers_intel_breach_alert_and_response_mission_when_hostile(): void
    {
        $attacker = Faction::create(['name' => 'Blue Vipers', 'slug' => 'blue_vipers', 'color' => '#3b82f6']);
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $user = User::create([
            'name' => 'Tester2',
            'email' => 'tester2@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $attacker->id,
            'codename' => 'TEST-AGENT-2',
            'energy' => 100,
        ]);

        $cell = $this->makeCell();
        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 70,
        ]);

        $mission = new Mission();
        $mission->title = 'Collect Intel X';
        $mission->briefing = 'Test briefing';
        $mission->type = 'intel';
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;
        $mission->meta = json_encode(['role' => 'intel']);
        $mission->save();

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);
        $assignment->markAsCompleted();

        $this->assertTrue(IntelAlert::where('cell_id', $cell->id)->where('alert_type', 'intel_breach')->exists());
        $this->assertTrue(Mission::where('origin_cell_id', $cell->id)->where('type', 'defensive-response')->exists());
    }
}

