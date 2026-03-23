<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorldScannerPoiContextTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $faction): User
    {
        $user = User::create([
            'name' => 'POI Agent ' . $faction->name,
            'email' => 'poi-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'POI-' . strtoupper($faction->slug),
            'energy' => 100,
        ]);

        return $user;
    }

    public function test_enemy_territory_poi_tends_to_be_offensive(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $enemy = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);
        $user = $this->makeUserWithProfile($friendly);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $response->assertStatus(200);
        $data = $response->json();
        $cellId = $data['cell_id'];

        $control = CellControl::getOrCreateForCell($cellId);
        $control->controlling_faction_id = $enemy->id;
        $control->control_value = 80;
        $control->save();

        $response2 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $response2->assertStatus(200);
        $data2 = $response2->json();

        $this->assertArrayHasKey('pois_in_range', $data2);
        $this->assertNotEmpty($data2['pois_in_range']);
        $poi = $data2['pois_in_range'][0];

        $this->assertContains($poi['type'], ['sabotage_point', 'intel_drop']);
        $this->assertContains($poi['poi_role'], ['sabotage_point', 'dead_drop', 'hostile_intel', 'intel_drop']);
    }

    public function test_friendly_territory_poi_tends_to_be_defensive(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($friendly);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 1.0,
            'lng' => 1.0,
        ]);
        $response->assertStatus(200);
        $data = $response->json();
        $cellId = $data['cell_id'];

        $control = CellControl::getOrCreateForCell($cellId);
        $control->controlling_faction_id = $friendly->id;
        $control->control_value = 80;
        $control->save();

        $response2 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 1.0,
            'lng' => 1.0,
        ]);
        $response2->assertStatus(200);
        $data2 = $response2->json();

        $this->assertArrayHasKey('pois_in_range', $data2);
        $this->assertNotEmpty($data2['pois_in_range']);
        $poi = $data2['pois_in_range'][0];

        $this->assertContains($poi['type'], ['secure_cache', 'intel_drop']);
        $this->assertContains($poi['poi_role'], ['secure_cache', 'relay_node', 'control_node', 'intel_drop']);
    }

    public function test_hidden_poi_generation_still_works(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($friendly);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 2.0,
            'lng' => 2.0,
        ]);
        $response->assertStatus(200);
        $data = $response->json();

        $this->assertArrayHasKey('cell_id', $data);
        $cellId = $data['cell_id'];

        $hidden = \App\Models\PointOfInterest::where('cell_id', $cellId)
            ->where('is_active', true)
            ->where('is_hidden', true)
            ->get();

        $this->assertNotEmpty($hidden);
        $this->assertSame('hidden_cache', $hidden->first()->type);
    }
}

