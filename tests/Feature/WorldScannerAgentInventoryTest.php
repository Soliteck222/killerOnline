<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorldScannerAgentInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_is_exposed_in_world_scan(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = User::create([
            'name' => 'Inventory Agent',
            'email' => 'inventory@example.com',
            'password' => bcrypt('password'),
        ]);

        $profile = AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'INV-AGENT',
            'energy' => 50,
            'intel' => 10,
            'xp' => 0,
            'meta' => [
                'inventory' => [
                    'credits' => 100,
                    'supplies' => 5,
                    'keys' => 1,
                    'scrap' => 2,
                ],
            ],
        ]);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertArrayHasKey('agent', $data);
        $agent = $data['agent'];
        $this->assertArrayHasKey('inventory', $agent);
        $inv = $agent['inventory'];

        $this->assertSame(100, $inv['credits']);
        $this->assertSame(5, $inv['supplies']);
        $this->assertSame(1, $inv['keys']);
        $this->assertSame(2, $inv['scrap']);
    }
}

