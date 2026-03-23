<?php

namespace Tests\Feature;

use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulateFactionActivityApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'simulate-api-' . uniqid();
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

    public function test_endpoint_returns_ok_and_actions_array(): void
    {
        $response = $this->postJson('/api/simulate-faction-activity', []);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertArrayHasKey('actions', $data);
        $this->assertIsArray($data['actions']);
    }

    public function test_endpoint_handles_no_valid_cells(): void
    {
        // No factions or cell control → no actions possible
        $response = $this->postJson('/api/simulate-faction-activity', []);
        $response->assertStatus(200);
        $data = $response->json();
        $this->assertArrayHasKey('actions', $data);
        $this->assertIsArray($data['actions']);
    }

    public function test_simulate_then_world_scan_can_reflect_changes(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 60,
        ]);

        $response = $this->postJson('/api/simulate-faction-activity', []);
        $response->assertStatus(200);

        $territoryAfter = CellControl::getOrCreateForCell($cell->id);
        $this->assertNotNull($territoryAfter);
        $this->assertArrayHasKey('control_value', $territoryAfter->toArray());
    }
}

