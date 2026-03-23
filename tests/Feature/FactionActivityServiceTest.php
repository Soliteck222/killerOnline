<?php

namespace Tests\Feature;

use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\IntelAlert;
use App\Services\FactionActivityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactionActivityServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'faction-activity-' . uniqid();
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

    public function test_sabotage_simulation_changes_control_and_creates_alert(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        $control = CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 60,
        ]);

        /** @var FactionActivityService $service */
        $service = app(FactionActivityService::class);

        $result = $service->simulateSabotage($attacker);

        $this->assertNotNull($result);
        $control->refresh();
        $this->assertSame(45, (int) $control->control_value);
        $this->assertTrue(
            IntelAlert::where('cell_id', $cell->id)->where('alert_type', 'territory_sabotage')->exists()
        );
    }

    public function test_intel_activity_simulation_creates_intel_breach_alert_only(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        $control = CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 70,
        ]);

        /** @var FactionActivityService $service */
        $service = app(FactionActivityService::class);

        $result = $service->simulateIntelActivity($attacker);

        $this->assertNotNull($result);
        $control->refresh();
        $this->assertSame(70, (int) $control->control_value);
        $this->assertTrue(
            IntelAlert::where('cell_id', $cell->id)->where('alert_type', 'intel_breach')->exists()
        );
    }

    public function test_intel_activity_simulation_is_deduped(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 70,
        ]);

        /** @var FactionActivityService $service */
        $service = app(FactionActivityService::class);

        $service->simulateIntelActivity($attacker);
        $service->simulateIntelActivity($attacker);

        $this->assertSame(
            1,
            IntelAlert::where('cell_id', $cell->id)->where('alert_type', 'intel_breach')->count()
        );
    }
}

