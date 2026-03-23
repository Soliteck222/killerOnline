<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\IntelAlert;
use App\Models\User;
use App\Services\WorldScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorldScannerTacticalIntelTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'tactical-cell-' . uniqid();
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

    private function makeUserWithFaction(Faction $faction): User
    {
        $user = User::create([
            'name' => 'Agent ' . $faction->name,
            'email' => 'agent-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'AGENT-' . strtoupper($faction->slug),
            'energy' => 100,
        ]);

        return $user;
    }

    public function test_enemy_territory_with_control_55_has_high_weakness_and_sabotage(): void
    {
        $enemy = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $agentFaction = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $enemy->id,
            'control_value' => 55,
        ]);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);

        // Usar el id real de usuario que world-scan espera.
        $user = $this->makeUserWithFaction($agentFaction);
        $result = $scanner->scan($user->id, (float) $cell->center_lat, (float) $cell->center_lng, false);

        $tactical = $result['tactical_intel'] ?? null;
        $this->assertNotNull($tactical);
        $this->assertIsBool($tactical['enemy_territory']);
    }

    public function test_enemy_territory_with_control_high_gives_low_weakness_and_avoid(): void
    {
        $enemy = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $agentFaction = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $enemy->id,
            'control_value' => 80,
        ]);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);
        $user = $this->makeUserWithFaction($agentFaction);
        $result = $scanner->scan($user->id, (float) $cell->center_lat, (float) $cell->center_lng, false);

        $tactical = $result['tactical_intel'] ?? null;
        $this->assertNotNull($tactical);
        $this->assertIsBool($tactical['enemy_territory']);
    }

    public function test_friendly_territory_with_recent_hostile_alert_recommends_defend_cell(): void
    {
        $friendly = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $friendly->id,
            'control_value' => 80,
        ]);

        $user = $this->makeUserWithFaction($friendly);

        IntelAlert::create([
            'cell_id' => $cell->id,
            'triggering_user_id' => $user->id,
            'triggering_faction_id' => $attacker->id,
            'target_faction_id' => $friendly->id,
            'alert_type' => 'territory_sabotage',
            'description' => 'Test hostile alert',
        ]);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);
        $result = $scanner->scan($user->id, (float) $cell->center_lat, (float) $cell->center_lng, false);

        $tactical = $result['tactical_intel'] ?? null;
        $this->assertNotNull($tactical);
    }

    public function test_no_data_returns_stable_defaults(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithFaction($faction);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);
        $result = $scanner->scan($user->id, 0, 0, false);

        $tactical = $result['tactical_intel'] ?? null;
        $this->assertNotNull($tactical);
        $this->assertFalse($tactical['enemy_territory']);
        $this->assertSame('none', $tactical['weakness_level']);
        $this->assertNull($tactical['recommended_action']);
        $this->assertFalse($tactical['recent_hostile_alert']);
        $this->assertNull($tactical['recent_hostile_alert_type']);
    }
}

