<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\PointOfInterest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PoiInteractTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $faction): User
    {
        $user = User::create([
            'name' => 'POI Tester ' . $faction->name,
            'email' => 'poi-tester-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'POIT-' . strtoupper($faction->slug),
            'energy' => 50,
            'intel' => 0,
            'xp' => 0,
        ]);

        return $user;
    }

    private function makeCellWithPoi(string $type = 'intel_drop', bool $hidden = false): array
    {
        $cell = new Cell();
        $cell->cell_key = 'poi-interact-' . uniqid();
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
        $poi->name = 'Test POI';
        $poi->slug = 'test-poi-' . $cell->id;
        $poi->type = $type;
        $poi->lat = 0.0;
        $poi->lng = 0.0;
        $poi->interaction_radius_m = 60;
        $poi->is_active = true;
        $poi->is_hidden = $hidden;
        $poi->save();

        return [$cell, $poi];
    }

    public function test_valid_interaction_with_nearby_poi_grants_reward(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        [$cell, $poi] = $this->makeCellWithPoi('intel_drop', false);

        $response = $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertFalse($data['cooldown_active']);
        $this->assertArrayHasKey('rewards', $data);
        $this->assertGreaterThanOrEqual(1, $data['rewards']['intel'] + $data['rewards']['xp'] + $data['rewards']['energy'] + $data['rewards']['credits'] + $data['rewards']['supplies'] + $data['rewards']['keys'] + $data['rewards']['scrap']);
    }

    public function test_interaction_out_of_range_fails(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        [$cell, $poi] = $this->makeCellWithPoi('intel_drop', false);

        $response = $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 10.0,
            'lng' => 10.0,
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('error', $response->json());
    }

    public function test_cooldown_prevents_immediate_spam(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        [$cell, $poi] = $this->makeCellWithPoi('intel_drop', false);

        $first = $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $first->assertStatus(200);

        $second = $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $second->assertStatus(200);
        $data = $second->json();
        $this->assertTrue($data['cooldown_active']);
    }

    public function test_hidden_cache_interaction_grants_bigger_reward(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        [$cell, $poi] = $this->makeCellWithPoi('hidden_cache', true);

        // Asegurarnos de que el perfil parte de 0 intel/xp/energy conocido.
        $profile = AgentProfile::where('user_id', $user->id)->firstOrFail();
        $profile->intel = 0;
        $profile->xp = 0;
        $profile->energy = 0;
        $profile->save();

        $response = $this->postJson('/api/poi-interact', [
            'user_id' => $user->id,
            'poi_id' => $poi->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertFalse($data['cooldown_active']);
        $this->assertSame('hidden_cache', $data['poi_role']);
        $this->assertGreaterThanOrEqual(10, $data['rewards']['intel']);
        $this->assertGreaterThanOrEqual(10, $data['rewards']['xp']);
    }
}

