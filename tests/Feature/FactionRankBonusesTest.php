<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\PointOfInterest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactionRankBonusesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $faction, int $rep): User
    {
        $user = User::create([
            'name' => 'Rank Agent ' . $rep,
            'email' => 'rank-' . $rep . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'RANK-' . $rep,
            'energy' => 100,
            'intel' => 0,
            'xp' => 0,
            'meta' => [
                'inventory' => ['credits' => 0, 'supplies' => 0, 'keys' => 0, 'scrap' => 0],
                'faction_reputation' => $rep,
                'mission_points' => 0,
            ],
        ]);

        return $user;
    }

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'rank-cell-' . uniqid();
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

        return $cell;
    }

    public function test_recruit_gets_no_mission_points_bonus(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 0); // Recruit
        $cell = $this->makeCell();

        $mission = new Mission();
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->type = 'secure';
        $mission->title = 'Bonus Test';
        $mission->briefing = 'Test.';
        $mission->reward_xp = 1;
        $mission->reward_points = 10;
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
        $this->assertSame(10, (int) $profile->mission_points);
    }

    public function test_operative_gets_plus1_points_bonus(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 20); // Operative
        $cell = $this->makeCell();

        $mission = new Mission();
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->type = 'secure';
        $mission->title = 'Bonus Test';
        $mission->briefing = 'Test.';
        $mission->reward_xp = 1;
        $mission->reward_points = 10;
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
        $this->assertSame(11, (int) $profile->mission_points);
    }

    public function test_specialist_gets_plus2_points_and_plus1_intel_on_intel_like_poi(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 50); // Specialist
        $cell = $this->makeCell();

        // POI intel-like.
        $poi = new PointOfInterest();
        $poi->cell_id = $cell->id;
        $poi->name = 'Intel Drop';
        $poi->slug = 'intel-drop-' . $cell->id;
        $poi->type = 'intel_drop';
        $poi->lat = 0.0;
        $poi->lng = 0.0;
        $poi->interaction_radius_m = 60;
        $poi->is_active = true;
        $poi->is_hidden = false;
        $poi->save();

        $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ])->assertStatus(200);

        $profile = AgentProfile::where('user_id', $user->id)->firstOrFail();
        // Base intel_drop da +5 intel; Specialist añade +1.
        $this->assertSame(6, (int) $profile->intel);

        // Misión para bonus de puntos.
        $mission = new Mission();
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->type = 'secure';
        $mission->title = 'Bonus Test';
        $mission->briefing = 'Test.';
        $mission->reward_xp = 1;
        $mission->reward_points = 10;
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

        $profile->refresh();
        $this->assertSame(12, (int) $profile->mission_points);
    }

    public function test_handler_gets_plus3_points_plus2_intel_and_plus1_rep_on_mission_completion(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 100); // Handler
        $cell = $this->makeCell();

        // POI intel-like.
        $poi = new PointOfInterest();
        $poi->cell_id = $cell->id;
        $poi->name = 'Intel Drop';
        $poi->slug = 'intel-drop-' . $cell->id;
        $poi->type = 'intel_drop';
        $poi->lat = 0.0;
        $poi->lng = 0.0;
        $poi->interaction_radius_m = 60;
        $poi->is_active = true;
        $poi->is_hidden = false;
        $poi->save();

        $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ])->assertStatus(200);

        $profile = AgentProfile::where('user_id', $user->id)->firstOrFail();
        // Base intel_drop da +5 intel; Handler añade +2.
        $this->assertSame(7, (int) $profile->intel);

        $startingRep = (int) $profile->faction_reputation;

        // Misión para bonus de puntos y rep extra.
        $mission = new Mission();
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->type = 'secure';
        $mission->title = 'Bonus Test';
        $mission->briefing = 'Test.';
        $mission->reward_xp = 1;
        $mission->reward_points = 10;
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

        $profile->refresh();
        $this->assertSame(13, (int) $profile->mission_points);
        // Base rep por misión normal = +5, Handler añade +1 => +6.
        $this->assertSame($startingRep + 6, (int) $profile->faction_reputation);
    }

    public function test_world_scan_exposes_bonus_summary(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 20); // Operative

        $resp = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp->assertStatus(200);

        $agent = $resp->json('agent');
        $this->assertSame('Operative', $agent['faction_rank']);
        $this->assertNotEmpty($agent['faction_bonus_summary']);
    }
}

