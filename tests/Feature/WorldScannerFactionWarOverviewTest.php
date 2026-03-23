<?php

namespace Tests\Feature;

use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\IntelAlert;
use App\Models\User;
use App\Models\AgentProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorldScannerFactionWarOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithProfile(?Faction $faction = null): User
    {
        $user = User::factory()->create();

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction?->id,
            'codename' => 'WAR-OVERVIEW',
            'energy' => 100,
        ]);

        return $user;
    }

    private function makeCellAt(float $lat, float $lng): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'war-overview-' . uniqid();
        $cell->grid_x = 1;
        $cell->grid_y = 1;
        $cell->size_m = 200;
        $cell->center_lat = $lat;
        $cell->center_lng = $lng;
        $cell->min_lat = $lat;
        $cell->max_lat = $lat;
        $cell->min_lng = $lng;
        $cell->max_lng = $lng;
        $cell->save();

        return $cell;
    }

    public function test_world_scan_exposes_faction_war_overview_structure(): void
    {
        $user = $this->makeUserWithProfile();

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertArrayHasKey('faction_war_overview', $data);
        $overview = $data['faction_war_overview'];
        $this->assertIsArray($overview);
    }

    public function test_controlled_and_contested_cells_are_counted_correctly(): void
    {
        $factionA = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $factionB = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $user = $this->makeUserWithProfile($factionA);

        $cell1 = $this->makeCellAt(0.0, 0.0);
        $cell2 = $this->makeCellAt(0.1, 0.1);
        $cell3 = $this->makeCellAt(0.2, 0.2);

        CellControl::create([
            'cell_id' => $cell1->id,
            'controlling_faction_id' => $factionA->id,
            'control_value' => 60,
        ]);

        CellControl::create([
            'cell_id' => $cell2->id,
            'controlling_faction_id' => $factionA->id,
            'control_value' => 30,
        ]);

        CellControl::create([
            'cell_id' => $cell3->id,
            'controlling_faction_id' => $factionB->id,
            'control_value' => 80,
        ]);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $overview = $data['faction_war_overview'];

        $entryA = collect($overview)->firstWhere('faction_id', $factionA->id);
        $this->assertNotNull($entryA);
        $this->assertSame(1, (int) $entryA['controlled_cells']);
        $this->assertSame(1, (int) $entryA['contested_cells']);

        $entryB = collect($overview)->firstWhere('faction_id', $factionB->id);
        $this->assertNotNull($entryB);
        $this->assertSame(1, (int) $entryB['controlled_cells']);
        $this->assertSame(0, (int) $entryB['contested_cells']);
    }

    public function test_total_control_value_and_active_alerts_calculated_correctly(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);

        $cell1 = $this->makeCellAt(1.0, 1.0);
        $cell2 = $this->makeCellAt(2.0, 2.0);

        CellControl::create([
            'cell_id' => $cell1->id,
            'controlling_faction_id' => $faction->id,
            'control_value' => 40,
        ]);

        CellControl::create([
            'cell_id' => $cell2->id,
            'controlling_faction_id' => $faction->id,
            'control_value' => 70,
        ]);

        IntelAlert::create([
            'cell_id' => $cell1->id,
            'triggering_user_id' => $user->id,
            'triggering_faction_id' => $faction->id,
            'target_faction_id' => $faction->id,
            'alert_type' => 'test_alert',
            'description' => 'Test alert 1',
        ]);

        IntelAlert::create([
            'cell_id' => $cell2->id,
            'triggering_user_id' => $user->id,
            'triggering_faction_id' => $faction->id,
            'target_faction_id' => $faction->id,
            'alert_type' => 'test_alert',
            'description' => 'Test alert 2',
        ]);

        IntelAlert::create([
            'cell_id' => $cell2->id,
            'triggering_user_id' => $user->id,
            'triggering_faction_id' => $faction->id,
            'target_faction_id' => $faction->id,
            'alert_type' => 'resolved_alert',
            'description' => 'Resolved alert',
            'resolved_at' => Carbon::now(),
        ]);

        $response = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 1.0,
            'lng' => 1.0,
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $overview = $data['faction_war_overview'];

        $entry = collect($overview)->firstWhere('faction_id', $faction->id);
        $this->assertNotNull($entry);

        $this->assertSame(110, (int) $entry['total_control_value']);
        $this->assertSame(2, (int) $entry['active_alerts']);
    }
}

