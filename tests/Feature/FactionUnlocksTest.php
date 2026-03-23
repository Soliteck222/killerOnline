<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\Faction;
use App\Models\PointOfInterest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactionUnlocksTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(Faction $faction, int $rep, int $intel = 10): User
    {
        $user = User::create([
            'name' => 'Unlock Agent ' . $rep,
            'email' => 'unlock-' . $rep . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'UNLOCK-' . $rep,
            'energy' => 50,
            'intel' => $intel,
            'xp' => 0,
            'meta' => [
                'inventory' => ['credits' => 100, 'supplies' => 10, 'keys' => 0, 'scrap' => 0],
                'faction_reputation' => $rep,
            ],
        ]);

        return $user;
    }

    public function test_faction_unlocks_by_rank(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $recruitUser = $this->makeUserWithProfile($faction, 0);
        $operativeUser = $this->makeUserWithProfile($faction, 20);
        $specialistUser = $this->makeUserWithProfile($faction, 50);
        $handlerUser = $this->makeUserWithProfile($faction, 100);

        $this->assertSame([], AgentProfile::where('user_id', $recruitUser->id)->firstOrFail()->faction_unlocks);
        $this->assertSame(['extra_scan_charge'], AgentProfile::where('user_id', $operativeUser->id)->firstOrFail()->faction_unlocks);
        $this->assertSame(['extra_scan_charge', 'field_cache_request'], AgentProfile::where('user_id', $specialistUser->id)->firstOrFail()->faction_unlocks);
        $this->assertSame(['extra_scan_charge', 'field_cache_request', 'priority_ping'], AgentProfile::where('user_id', $handlerUser->id)->firstOrFail()->faction_unlocks);
    }

    public function test_extra_scan_charge_reduces_intel_scan_cost(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $recruitUser = $this->makeUserWithProfile($faction, 0, 10);
        $operativeUser = $this->makeUserWithProfile($faction, 20, 10);

        $cell = new Cell();
        $cell->cell_key = 'unlock-intel-' . uniqid();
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

        // Recruit: coste 10.
        $this->postJson('/api/intel/scan', [
            'user_id' => $recruitUser->id,
            'cell_id' => $cell->id,
        ])->assertStatus(200);

        $recruitProfile = AgentProfile::where('user_id', $recruitUser->id)->firstOrFail();
        $this->assertSame(0, (int) $recruitProfile->intel);

        // Operative: coste 8.
        $this->postJson('/api/intel/scan', [
            'user_id' => $operativeUser->id,
            'cell_id' => $cell->id,
        ])->assertStatus(200);

        $operativeProfile = AgentProfile::where('user_id', $operativeUser->id)->firstOrFail();
        $this->assertSame(2, (int) $operativeProfile->intel);
    }

    public function test_field_cache_request_requires_specialist(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $recruitUser = $this->makeUserWithProfile($faction, 0);
        $specialistUser = $this->makeUserWithProfile($faction, 50);

        // Recruit no puede usar field_cache_request.
        $this->postJson('/api/agent-action', [
            'user_id' => $recruitUser->id,
            'action' => 'field_cache_request',
        ])->assertStatus(422);

        // Specialist sí puede.
        $this->postJson('/api/agent-action', [
            'user_id' => $specialistUser->id,
            'action' => 'field_cache_request',
        ])->assertStatus(200);

        $profile = AgentProfile::where('user_id', $specialistUser->id)->firstOrFail();
        $inv = $profile->inventory;
        $this->assertSame(85, $inv['credits']); // 100 - 15
        $this->assertSame(15, $inv['supplies']); // 10 + 5
    }

    public function test_priority_ping_extends_ping_duration(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $operativeUser = $this->makeUserWithProfile($faction, 20);
        $handlerUser = $this->makeUserWithProfile($faction, 100);

        // Operative ping.
        $this->postJson('/api/agent-action', [
            'user_id' => $operativeUser->id,
            'action' => 'buy_intel_ping',
        ])->assertStatus(200);
        $respOp = $this->postJson('/api/world-scan', [
            'user_id' => $operativeUser->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $respOp->assertStatus(200);
        $pingOp = $respOp->json('intel_ping_result');

        // Handler ping.
        $this->postJson('/api/agent-action', [
            'user_id' => $handlerUser->id,
            'action' => 'buy_intel_ping',
        ])->assertStatus(200);
        $respHandler = $this->postJson('/api/world-scan', [
            'user_id' => $handlerUser->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $respHandler->assertStatus(200);
        $pingHandler = $respHandler->json('intel_ping_result');

        $this->assertNotEmpty($pingOp['expires_at']);
        $this->assertNotEmpty($pingHandler['expires_at']);

        $opExpires = \Illuminate\Support\Carbon::parse($pingOp['expires_at']);
        $handlerExpires = \Illuminate\Support\Carbon::parse($pingHandler['expires_at']);

        $this->assertTrue($handlerExpires->gt($opExpires));
    }

    public function test_world_scan_exposes_faction_unlocks(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction, 50); // Specialist

        $resp = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);
        $resp->assertStatus(200);

        $agent = $resp->json('agent');
        $this->assertSame('Specialist', $agent['faction_rank']);
        $this->assertSame(['extra_scan_charge', 'field_cache_request'], $agent['faction_unlocks']);
    }
}

