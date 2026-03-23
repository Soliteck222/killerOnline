<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentActionTest extends TestCase
{
    use RefreshDatabase;

    private function makeProfile(array $inventory): AgentProfile
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = User::create([
            'name' => 'Action Agent',
            'email' => 'action-agent@example.com',
            'password' => bcrypt('password'),
        ]);

        return AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'ACT-AGENT',
            'energy' => 50,
            'intel' => 0,
            'xp' => 0,
            'meta' => [
                'inventory' => $inventory,
            ],
        ]);
    }

    public function test_recharge_kit_consumes_supplies_and_gives_energy(): void
    {
        $profile = $this->makeProfile([
            'credits' => 0,
            'supplies' => 3,
            'keys' => 0,
            'scrap' => 0,
        ]);

        $response = $this->postJson('/api/agent-action', [
            'user_id' => $profile->user_id,
            'action' => 'recharge_kit',
        ]);

        $response->assertStatus(200);
        $profile->refresh();
        $inv = $profile->inventory;

        $this->assertSame(1, $inv['supplies']);
        $this->assertSame(65, (int) $profile->energy);
    }

    public function test_buy_intel_ping_consumes_credits_and_gives_intel(): void
    {
        $profile = $this->makeProfile([
            'credits' => 25,
            'supplies' => 0,
            'keys' => 0,
            'scrap' => 0,
        ]);

        $response = $this->postJson('/api/agent-action', [
            'user_id' => $profile->user_id,
            'action' => 'buy_intel_ping',
        ]);

        $response->assertStatus(200);
        $profile->refresh();
        $inv = $profile->inventory;

        $this->assertSame(5, $inv['credits']);
        $this->assertSame(10, (int) $profile->intel);
    }

    public function test_craft_field_tool_consumes_scrap_and_supplies_and_gives_key(): void
    {
        $profile = $this->makeProfile([
            'credits' => 0,
            'supplies' => 2,
            'keys' => 0,
            'scrap' => 2,
        ]);

        $response = $this->postJson('/api/agent-action', [
            'user_id' => $profile->user_id,
            'action' => 'craft_field_tool',
        ]);

        $response->assertStatus(200);
        $profile->refresh();
        $inv = $profile->inventory;

        $this->assertSame(1, $inv['supplies']);
        $this->assertSame(1, $inv['scrap']);
        $this->assertSame(1, $inv['keys']);
    }

    public function test_action_fails_if_not_enough_resources(): void
    {
        $profile = $this->makeProfile([
            'credits' => 0,
            'supplies' => 0,
            'keys' => 0,
            'scrap' => 0,
        ]);

        $response = $this->postJson('/api/agent-action', [
            'user_id' => $profile->user_id,
            'action' => 'recharge_kit',
        ]);

        $response->assertStatus(422);
        $data = $response->json();
        $this->assertArrayHasKey('error', $data);

        $profile->refresh();
        $inv = $profile->inventory;
        $this->assertSame(0, $inv['supplies']);
        $this->assertSame(50, (int) $profile->energy);
    }
}

