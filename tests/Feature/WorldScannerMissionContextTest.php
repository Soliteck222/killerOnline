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

class WorldScannerMissionContextTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'mission-context-' . uniqid();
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
            'name' => 'Context Agent ' . $faction->name,
            'email' => 'context-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'CTX-' . strtoupper($faction->slug),
            'energy' => 100,
        ]);

        return $user;
    }

    public function test_enemy_territory_generates_offensive_mission_for_c3r(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $user = $this->makeUserWithProfile($attacker);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 70,
        ]);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $missions = $data['missions'] ?? [];
        $this->assertNotEmpty($missions);

        $first = $missions[0];
        $this->assertSame('sabotage', $first['mission_role']);
        $this->assertTrue(
            str_contains($first['type'], 'sabotage') || str_contains($first['type'], 'disrupt')
        );
    }

    public function test_neutral_territory_generates_secure_type_for_unit57(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $missions = $data['missions'] ?? [];
        $this->assertNotEmpty($missions);

        $first = $missions[0];
        $this->assertSame('control', $first['mission_role']);
        $this->assertSame('secure', $first['type']);
    }
}

