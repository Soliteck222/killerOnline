<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IntelPingMissionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $friendly): User
    {
        $user = User::create([
            'name' => 'Ping Mission Agent',
            'email' => 'ping-mission@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $friendly->id,
            'codename' => 'PING-MISSION',
            'energy' => 50,
            'intel' => 10,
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

        return $user;
    }

    public function test_intel_ping_generates_contextual_mission_for_enemy_control(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $enemy = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);
        $user = $this->makeUserWithProfile($friendly);

        // Primer world-scan para crear celda.
        $resp1 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp1->assertStatus(200);
        $cellId = $resp1->json('cell_id');

        // Marcar la celda como territorio enemigo fuerte.
        $control = CellControl::getOrCreateForCell($cellId);
        $control->controlling_faction_id = $enemy->id;
        $control->control_value = 80;
        $control->save();

        // Ejecutar buy_intel_ping para activar el estado de ping.
        $this->postJson('/api/agent-action', [
            'user_id' => $user->id,
            'action' => 'buy_intel_ping',
        ])->assertStatus(200);

        // Segundo world-scan: debe generar misión de intel ping.
        $resp2 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp2->assertStatus(200);

        $missions = Mission::where('origin_cell_id', $cellId)
            ->where('status', 'active')
            ->get();

        $pingMissions = $missions->filter(function (Mission $m) {
            $meta = json_decode($m->meta ?? '{}', true) ?: [];
            return ($meta['intel_ping_generated'] ?? false) === true;
        });

        $this->assertNotEmpty($pingMissions);
        /** @var Mission $mission */
        $mission = $pingMissions->first();
        $meta = json_decode($mission->meta ?? '{}', true) ?: [];

        $this->assertSame('intel-ping-recon', $mission->type);
        $this->assertSame('enemy_control', $meta['intel_ping_reason'] ?? null);
        $this->assertArrayHasKey('intel_ping_expires_at', $meta);
    }

    public function test_intel_ping_mission_is_not_duplicated(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $enemy = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);
        $user = $this->makeUserWithProfile($friendly);

        $resp1 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 1.0,
            'lng' => 1.0,
        ]);
        $resp1->assertStatus(200);
        $cellId = $resp1->json('cell_id');

        $control = CellControl::getOrCreateForCell($cellId);
        $control->controlling_faction_id = $enemy->id;
        $control->control_value = 80;
        $control->save();

        // Activar ping.
        $this->postJson('/api/agent-action', [
            'user_id' => $user->id,
            'action' => 'buy_intel_ping',
        ])->assertStatus(200);

        $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 1.0,
            'lng' => 1.0,
        ])->assertStatus(200);

        $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 1.0,
            'lng' => 1.0,
        ])->assertStatus(200);

        $missions = Mission::where('origin_cell_id', $cellId)
            ->where('status', 'active')
            ->get();

        $pingMissions = $missions->filter(function (Mission $m) {
            $meta = json_decode($m->meta ?? '{}', true) ?: [];
            return ($meta['intel_ping_generated'] ?? false) === true;
        });

        $this->assertCount(1, $pingMissions);
    }

    public function test_intel_ping_mission_expires_when_ping_expires(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = User::create([
            'name' => 'Ping Mission Expire',
            'email' => 'ping-mission-expire@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $friendly->id,
            'codename' => 'PING-EXPIRE',
            'energy' => 50,
            'intel' => 10,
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

        $resp1 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 2.0,
            'lng' => 2.0,
        ]);
        $resp1->assertStatus(200);
        $cellId = $resp1->json('cell_id');

        $mission = new Mission();
        $mission->status = 'active';
        $mission->origin_cell_id = $cellId;
        $mission->target_cell_id = $cellId;
        $mission->type = 'intel-ping-recon';
        $mission->title = 'Old Ping Mission';
        $mission->briefing = 'Old mission linked to expired ping.';
        $mission->reward_xp = 10;
        $mission->reward_points = 5;
        $mission->meta = json_encode([
            'intel_ping_generated' => true,
            'intel_ping_reason' => 'enemy_control',
            'intel_ping_expires_at' => Carbon::now()->subMinutes(1)->toIso8601String(),
        ]);
        $mission->save();

        $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 2.0,
            'lng' => 2.0,
        ])->assertStatus(200);

        $mission->refresh();
        $this->assertSame('archived', $mission->status);
    }
}

