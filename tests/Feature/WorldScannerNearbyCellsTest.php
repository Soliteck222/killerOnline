<?php

namespace Tests\Feature;

use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorldScannerNearbyCellsTest extends TestCase
{
    use RefreshDatabase;

    public function test_world_scan_includes_nearby_cells_block(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);

        $user = User::create([
            'name' => 'Nearby Tester',
            'email' => 'nearby@example.com',
            'password' => bcrypt('password'),
        ]);

        // Primer scan para crear una celda base.
        $response1 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response1->assertStatus(200);
        $data1 = $response1->json();
        $cellId = $data1['cell_id'];

        $baseCell = Cell::findOrFail($cellId);

        // Crear una celda vecina manualmente (grid_x + 1, mismo grid_y y size).
        $neighbor = new Cell();
        $neighbor->cell_key = 'test-neighbor-' . uniqid();
        $neighbor->grid_x = $baseCell->grid_x + 1;
        $neighbor->grid_y = $baseCell->grid_y;
        $neighbor->size_m = $baseCell->size_m;
        $neighbor->center_lat = 0;
        $neighbor->center_lng = 0;
        $neighbor->min_lat = 0;
        $neighbor->max_lat = 0;
        $neighbor->min_lng = 0;
        $neighbor->max_lng = 0;
        $neighbor->save();

        CellControl::create([
            'cell_id' => $neighbor->id,
            'controlling_faction_id' => $faction->id,
            'control_value' => 60,
        ]);

        // Segundo scan para recoger nearby_cells.
        $response2 = $this->postJson('/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 0.0,
            'lng' => 0.0,
        ]);

        $response2->assertStatus(200);
        $data2 = $response2->json();

        $this->assertArrayHasKey('nearby_cells', $data2);
        $nearby = $data2['nearby_cells'];
        $this->assertIsArray($nearby);
        $this->assertNotEmpty($nearby);

        $current = collect($nearby)->firstWhere('is_current_cell', true);
        $this->assertNotNull($current);
        $this->assertSame($cellId, $current['cell_id']);
        $this->assertSame('current', $current['visibility_state']);

        $neighborEntry = collect($nearby)->firstWhere('cell_id', $neighbor->id);
        $this->assertNotNull($neighborEntry);
        $this->assertTrue($neighborEntry['exists_in_db']);
        $this->assertSame(60, (int) $neighborEntry['control_value']);
        $this->assertSame('controlled', $neighborEntry['territory_status']);
        $this->assertArrayHasKey('center_lat', $neighborEntry);
        $this->assertArrayHasKey('center_lng', $neighborEntry);

        // Al menos una entrada de grid sin celda en DB.
        $empty = collect($nearby)->firstWhere('exists_in_db', false);
        $this->assertNotNull($empty);
        $this->assertNull($empty['cell_id']);
        $this->assertSame(0, (int) $empty['control_value']);
        $this->assertSame('discovered', $empty['visibility_state']);
    }
}

