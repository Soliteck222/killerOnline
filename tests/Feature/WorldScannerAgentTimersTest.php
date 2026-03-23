<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorldScannerAgentTimersTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $faction, array $meta = []): User
    {
        $user = User::create([
            'name' => 'Timer Agent',
            'email' => 'timer-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'TIMER',
            'energy' => 50,
            'intel' => 20,
            'xp' => 0,
            'meta' => array_merge([
                'inventory' => ['credits' => 0, 'supplies' => 0, 'keys' => 0, 'scrap' => 0],
            ], $meta),
        ]);

        return $user;
    }

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'timer-cell-' . uniqid();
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

    public function test_world_scan_exposes_intel_scan_cooldown(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        // Congelar el tiempo para que los cálculos sean deterministas.
        $now = Carbon::now();
        Carbon::setTestNow($now);

        $cell = $this->makeCell();

        $meta = [
            'intel_scan' => [
                $cell->id => $now->copy()->subSeconds(5)->toIso8601String(), // quedan ~10s de cooldown
            ],
        ];

        $user = $this->makeUserWithProfile($faction, $meta);

        $resp = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp->assertStatus(200);

        $timers = $resp->json('agent_timers');
        $this->assertIsArray($timers);
        $intelScan = $timers['intel_scan'];
        $this->assertTrue($intelScan['cooldown_active']);
        $this->assertGreaterThanOrEqual(9, $intelScan['remaining_seconds']);
        $this->assertLessThanOrEqual(15, $intelScan['remaining_seconds']);

        Carbon::setTestNow();
    }

    public function test_world_scan_exposes_intel_ping_remaining_seconds(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $now = Carbon::now();
        Carbon::setTestNow($now);

        $cell = $this->makeCell();

        $meta = [
            'intel_ping' => [
                'active' => true,
                'created_at' => $now->toIso8601String(),
                'expires_at' => $now->copy()->addSeconds(30)->toIso8601String(),
            ],
        ];

        $user = $this->makeUserWithProfile($faction, $meta);

        $resp = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp->assertStatus(200);

        $timers = $resp->json('agent_timers');
        $this->assertIsArray($timers);
        $intelPing = $timers['intel_ping'];
        $this->assertTrue($intelPing['active']);
        $this->assertNotEmpty($intelPing['expires_at']);
        $this->assertGreaterThanOrEqual(29, $intelPing['remaining_seconds']);
        $this->assertLessThanOrEqual(30, $intelPing['remaining_seconds']);

        Carbon::setTestNow();
    }

    public function test_agent_timers_structure_stable_without_timers(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, []);
        $cell = $this->makeCell();

        $resp = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp->assertStatus(200);

        $timers = $resp->json('agent_timers');
        $this->assertIsArray($timers);

        $this->assertArrayHasKey('intel_scan', $timers);
        $this->assertArrayHasKey('intel_ping', $timers);
        $this->assertArrayHasKey('poi_interactions', $timers);

        $this->assertFalse($timers['intel_scan']['cooldown_active']);
        $this->assertSame(0, $timers['intel_scan']['remaining_seconds']);

        $this->assertFalse($timers['intel_ping']['active']);
        $this->assertSame(0, $timers['intel_ping']['remaining_seconds']);

        $this->assertSame(0, $timers['poi_interactions']['active_count']);
    }
}

