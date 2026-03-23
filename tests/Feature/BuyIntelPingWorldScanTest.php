<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BuyIntelPingWorldScanTest extends TestCase
{
    use RefreshDatabase;

    private function makeCellWithControl(Faction $enemy): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'intel-ping-' . uniqid();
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

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $enemy->id,
            'control_value' => 80,
        ]);

        return $cell;
    }

    public function test_buy_intel_ping_sets_temporary_state_and_world_scan_exposes_it(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $enemy = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $user = User::create([
            'name' => 'Ping Agent',
            'email' => 'ping-agent@example.com',
            'password' => bcrypt('password'),
        ]);

        $profile = AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $friendly->id,
            'codename' => 'PING-AGENT',
            'energy' => 50,
            'intel' => 0,
            'xp' => 0,
            'meta' => [
                'inventory' => [
                    'credits' => 40,
                    'supplies' => 0,
                    'keys' => 0,
                    'scrap' => 0,
                ],
            ],
        ]);

        $cell = $this->makeCellWithControl($enemy);

        // Acción buy_intel_ping.
        $respAction = $this->postJson('/api/agent-action', [
            'user_id' => $user->id,
            'action' => 'buy_intel_ping',
        ]);
        $respAction->assertStatus(200);

        $profile->refresh();
        $this->assertSame(10, (int) $profile->intel);
        $this->assertSame(20, $profile->inventory['credits']);

        // World-scan debe reflejar intel_ping_result activo.
        $respScan = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $respScan->assertStatus(200);

        $data = $respScan->json();
        $this->assertArrayHasKey('intel_ping_result', $data);
        $ping = $data['intel_ping_result'];

        $this->assertTrue($ping['active']);
        $this->assertNotEmpty($ping['expires_at']);
        $this->assertIsArray($ping['highlighted_cells']);
    }

    public function test_intel_ping_result_expires(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = User::create([
            'name' => 'Ping Agent 2',
            'email' => 'ping-agent2@example.com',
            'password' => bcrypt('password'),
        ]);

        $profile = AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $friendly->id,
            'codename' => 'PING-AGENT2',
            'energy' => 50,
            'intel' => 0,
            'xp' => 0,
            'meta' => [
                'inventory' => [
                    'credits' => 40,
                    'supplies' => 0,
                    'keys' => 0,
                    'scrap' => 0,
                ],
            ],
        ]);

        // Simular intel_ping expirado en meta.
        $meta = $profile->meta ?? [];
        $meta['intel_ping'] = [
            'active' => true,
            'created_at' => Carbon::now()->subMinutes(5)->toIso8601String(),
            'expires_at' => Carbon::now()->subMinutes(1)->toIso8601String(),
        ];
        $profile->meta = $meta;
        $profile->save();

        $cell = new Cell();
        $cell->cell_key = 'intel-ping-expire-' . uniqid();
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

        $respScan = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $respScan->assertStatus(200);

        $data = $respScan->json();
        $this->assertArrayHasKey('intel_ping_result', $data);
        $ping = $data['intel_ping_result'];

        $this->assertFalse($ping['active']);
        $this->assertIsArray($ping['highlighted_cells']);
    }
}

