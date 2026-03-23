<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\WorldScanController;
use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\PointOfInterest;
use App\Services\MissionResolutionService;
use App\Services\WorldScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactionObjectivesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAgentWithFaction(?Faction $faction = null): AgentProfile
    {
        $user = \App\Models\User::factory()->create();

        $faction ??= Faction::create([
            'name' => 'Unit57',
            'slug' => 'unit57',
            'color' => '#22c55e',
        ]);

        $profile = new AgentProfile();
        $profile->user_id = $user->id;
        $profile->faction_id = $faction->id;
        $profile->codename = 'TestAgent';
        $profile->alias = 'Test';
        $profile->level = 1;
        $profile->xp = 0;
        $profile->energy = 100;
        $profile->intel = 0;
        $profile->meta = [];
        $profile->save();

        return $profile->refresh();
    }

    private function makeCellWithPoi(): array
    {
        $cell = new Cell();
        $cell->cell_key = 'faction-objectives-' . uniqid();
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

        $poi = new PointOfInterest();
        $poi->cell_id = $cell->id;
        $poi->name = 'Test Intel Drop';
        $poi->slug = 'test-intel-drop-' . $cell->id;
        $poi->type = 'intel_drop';
        $poi->lat = 0;
        $poi->lng = 0;
        $poi->interaction_radius_m = 200;
        $poi->is_active = true;
        $poi->is_hidden = false;
        $poi->save();

        return [$cell, $poi];
    }

    public function test_initial_faction_objectives_are_generated_for_faction(): void
    {
        $profile = $this->makeAgentWithFaction();

        $objectives = $profile->faction_objectives;

        $this->assertIsArray($objectives);
        $this->assertNotEmpty($objectives);
        $first = $objectives[0];

        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('title', $first);
        $this->assertArrayHasKey('progress', $first);
        $this->assertArrayHasKey('target', $first);
        $this->assertArrayHasKey('reward', $first);
    }

    public function test_completing_relevant_action_increases_objective_progress(): void
    {
        $profile = $this->makeAgentWithFaction();
        [$cell, $poi] = $this->makeCellWithPoi();

        $control = CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $profile->faction_id,
            'control_value' => 60,
        ]);

        $beforeObjectives = $profile->faction_objectives;
        $firstBefore = $beforeObjectives[0];
        $this->assertSame(0, (int) $firstBefore['progress']);

        $response = $this->postJson('/api/poi-interact', [
            'user_id' => $profile->user_id,
            'poi_id' => $poi->id,
            'lat' => 0,
            'lng' => 0,
        ]);

        $response->assertStatus(200);

        $profile->refresh();
        $afterObjectives = $profile->faction_objectives;
        $firstAfter = $afterObjectives[0];

        $this->assertGreaterThan(
            (int) $firstBefore['progress'],
            (int) $firstAfter['progress'],
            'Faction objective progress should increase after a relevant POI interaction.'
        );
    }

    public function test_completing_objective_grants_reward(): void
    {
        $profile = $this->makeAgentWithFaction();
        $initialInventory = $profile->inventory;

        $meta = is_array($profile->meta) ? $profile->meta : (json_decode($profile->meta ?? '{}', true) ?: []);
        $meta['faction_objectives'] = [[
            'id' => 'test-complete',
            'title' => 'Test Objective',
            'description' => 'Complete for test reward',
            'progress' => 0,
            'target' => 1,
            'reward' => [
                'credits' => 50,
                'supplies' => 0,
                'keys' => 0,
                'scrap' => 0,
            ],
            'completed' => false,
        ]];
        $profile->meta = $meta;
        $profile->save();

        $profile->completeFactionObjective('test-complete');
        $profile->refresh();

        $finalInventory = $profile->inventory;

        $this->assertSame(
            $initialInventory['credits'] + 50,
            $finalInventory['credits']
        );

        $objectives = $profile->faction_objectives;
        $completed = collect($objectives)->firstWhere('id', 'test-complete');
        $this->assertNotNull($completed);
        $this->assertTrue((bool) ($completed['completed'] ?? false));
    }

    public function test_world_scan_exposes_faction_objectives_structure(): void
    {
        $profile = $this->makeAgentWithFaction();

        $scanner = app(WorldScanner::class);
        $result = $scanner->scan($profile->user_id, 0, 0, true);

        $this->assertArrayHasKey('agent', $result);
        $this->assertIsArray($result['agent']);
        $this->assertArrayHasKey('faction_objectives', $result['agent']);

        $objectives = $result['agent']['faction_objectives'];
        $this->assertIsArray($objectives);
        $this->assertNotEmpty($objectives);

        $first = $objectives[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('title', $first);
        $this->assertArrayHasKey('progress', $first);
        $this->assertArrayHasKey('target', $first);
        $this->assertArrayHasKey('reward', $first);
    }
}

