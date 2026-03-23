<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\PointOfInterest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FactionProgressionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $faction, int $rep = 0): User
    {
        $user = User::create([
            'name' => 'Rep Agent',
            'email' => 'rep-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'REP-' . strtoupper($faction->slug),
            'energy' => 50,
            'intel' => 10,
            'xp' => 0,
            'meta' => [
                'inventory' => [
                    'credits' => 40,
                    'supplies' => 5,
                    'keys' => 0,
                    'scrap' => 0,
                ],
                'faction_reputation' => $rep,
            ],
        ]);

        return $user;
    }

    private function makeCellWithPoi(string $type): array
    {
        $cell = new Cell();
        $cell->cell_key = 'rep-cell-' . uniqid();
        $cell->grid_x = 0;
        $cell->grid_y = 0;
        $cell->size_m = 200;
        $cell->center_lat = 0.0;
        $cell->center_lng = 0.0;
        $cell->min_lat = -0.001;
        $cell->max_lat = 0.001;
        $cell->min_lng = -0.001;
        $cell->max_lng = 0.001;
        $cell->save();

        $poi = new PointOfInterest();
        $poi->cell_id = $cell->id;
        $poi->name = 'Rep POI';
        $poi->slug = 'rep-poi-' . $cell->id;
        $poi->type = $type;
        $poi->lat = 0.0;
        $poi->lng = 0.0;
        $poi->interaction_radius_m = 60;
        $poi->is_active = true;
        $poi->is_hidden = false;
        $poi->save();

        return [$cell, $poi];
    }

    public function test_completing_normal_mission_increases_faction_reputation(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 0);

        $cell = new Cell();
        $cell->cell_key = 'rep-mission-' . uniqid();
        $cell->grid_x = 1;
        $cell->grid_y = 1;
        $cell->size_m = 200;
        $cell->center_lat = 0.0;
        $cell->center_lng = 0.0;
        $cell->min_lat = -0.001;
        $cell->max_lat = 0.001;
        $cell->min_lng = -0.001;
        $cell->max_lng = 0.001;
        $cell->save();

        $mission = new Mission();
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->type = 'secure';
        $mission->title = 'Normal Mission';
        $mission->briefing = 'Test mission.';
        $mission->reward_xp = 10;
        $mission->reward_points = 5;
        $mission->meta = json_encode(['role' => 'control']);
        $mission->save();

        $this->postJson('/api/missions/assign', [
            'user_id' => $user->id,
            'mission_id' => $mission->id,
        ])->assertStatus(200);

        $assignment = MissionAssignment::where('mission_id', $mission->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $this->postJson('/api/missions/complete', [
            'user_id' => $user->id,
            'assignment_id' => $assignment->id,
        ])->assertStatus(200);

        $profile = AgentProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(5, (int) $profile->faction_reputation);
        $this->assertSame('Recruit', (string) $profile->faction_rank);
    }

    public function test_poi_interaction_can_increase_reputation(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 0);
        [$cell, $poi] = $this->makeCellWithPoi('secure_cache');

        // Control friendly >= 50 para que el POI se considere favorable.
        \App\Models\CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $faction->id,
            'control_value' => 80,
        ]);

        $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ])->assertStatus(200);

        $profile = AgentProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertGreaterThanOrEqual(3, (int) $profile->faction_reputation);
    }

    public function test_world_scan_exposes_reputation_and_rank_mapping(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 55);

        $resp = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 5.0,
            'lng' => 5.0,
        ]);
        $resp->assertStatus(200);

        $agent = $resp->json('agent');
        $this->assertSame(55, $agent['faction_reputation']);
        $this->assertSame('Specialist', $agent['faction_rank']);
    }
}

