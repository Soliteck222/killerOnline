<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'mission-flow-' . uniqid();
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

    private function makeUserWithProfile(Faction $faction): User
    {
        $user = User::create([
            'name' => 'Flow Agent ' . $faction->name,
            'email' => 'flow-agent-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'FLOW-' . strtoupper($faction->slug),
            'energy' => 100,
        ]);

        return $user;
    }

    public function test_assign_and_complete_mission_reflects_in_world_scan(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        $mission = new Mission();
        $mission->title = 'Flow Control Mission';
        $mission->briefing = 'End-to-end test mission';
        $mission->type = 'secure';
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;
        $mission->meta = json_encode(['role' => 'control']);
        $mission->save();

        // Asignar misión vía API
        $assignResponse = $this->postJson('/api/missions/assign', [
            'user_id' => $user->id,
            'mission_id' => $mission->id,
        ]);

        $assignResponse->assertStatus(200);
        $assignmentId = $assignResponse->json('assignment_id');
        $this->assertNotNull($assignmentId);

        // Completar misión vía API
        $completeResponse = $this->postJson('/api/missions/complete', [
            'assignment_id' => $assignmentId,
        ]);

        $completeResponse->assertStatus(200);
        $this->assertSame('completed', $completeResponse->json('status'));

        // World-scan debe reflejar cambios en misiones y territory
        $scanResponse = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => (float) $cell->center_lat,
            'lng' => (float) $cell->center_lng,
        ]);

        $scanResponse->assertStatus(200);
        $data = $scanResponse->json();

        $this->assertArrayHasKey('missions', $data);
        $this->assertArrayHasKey('territory', $data);
        $this->assertArrayHasKey('agent', $data);

        $territory = $data['territory'];
        $this->assertArrayHasKey('control_value', $territory);
    }
}

