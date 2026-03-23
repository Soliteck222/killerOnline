<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\Faction;
use App\Models\PointOfInterest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntelScanActionTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'intel-scan-' . uniqid();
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

    private function makeProfileWithIntel(int $intel): AgentProfile
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = User::create([
            'name' => 'Intel Agent',
            'email' => 'intel-agent@example.com',
            'password' => bcrypt('password'),
        ]);

        return AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'INT-AGENT',
            'energy' => 50,
            'intel' => $intel,
            'xp' => 0,
        ]);
    }

    private function makeHiddenPoi(Cell $cell): PointOfInterest
    {
        $poi = new PointOfInterest();
        $poi->cell_id = $cell->id;
        $poi->name = 'Hidden Cache';
        $poi->slug = 'test-hidden-cache-' . $cell->id;
        $poi->type = 'hidden_cache';
        $poi->lat = 0.0;
        $poi->lng = 0.0;
        $poi->interaction_radius_m = 40;
        $poi->is_active = true;
        $poi->is_hidden = true;
        $poi->save();

        return $poi;
    }

    public function test_intel_scan_consumes_intel_when_sufficient(): void
    {
        $profile = $this->makeProfileWithIntel(20);
        $cell = $this->makeCell();

        $response = $this->postJson('/api/intel/scan', [
            'user_id' => $profile->user_id,
            'cell_id' => $cell->id,
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $profile->refresh();

        $this->assertSame(10, (int) $profile->intel);
        $this->assertSame(10, $data['intel_remaining']);
    }

    public function test_intel_scan_fails_when_not_enough_intel(): void
    {
        $profile = $this->makeProfileWithIntel(5);
        $cell = $this->makeCell();

        $response = $this->postJson('/api/intel/scan', [
            'user_id' => $profile->user_id,
            'cell_id' => $cell->id,
        ]);

        $response->assertStatus(422);
        $data = $response->json();
        $this->assertArrayHasKey('error', $data);
        $this->assertSame('Not enough intel.', $data['error']);

        $profile->refresh();
        $this->assertSame(5, (int) $profile->intel);
    }

    public function test_intel_scan_reveals_hidden_pois_and_unhides_them(): void
    {
        $profile = $this->makeProfileWithIntel(20);
        $cell = $this->makeCell();
        $hiddenPoi = $this->makeHiddenPoi($cell);

        $response = $this->postJson('/api/intel/scan', [
            'user_id' => $profile->user_id,
            'cell_id' => $cell->id,
        ]);

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertArrayHasKey('revealed_pois', $data);
        $this->assertCount(1, $data['revealed_pois']);
        $this->assertSame($hiddenPoi->id, $data['revealed_pois'][0]['id']);

        $hiddenPoi->refresh();
        $this->assertFalse((bool) $hiddenPoi->is_hidden);
    }

    public function test_intel_scan_cooldown_prevents_immediate_spam(): void
    {
        $profile = $this->makeProfileWithIntel(30);
        $cell = $this->makeCell();

        $first = $this->postJson('/api/intel/scan', [
            'user_id' => $profile->user_id,
            'cell_id' => $cell->id,
        ]);
        $first->assertStatus(200);

        $profile->refresh();
        $this->assertSame(20, (int) $profile->intel);

        $second = $this->postJson('/api/intel/scan', [
            'user_id' => $profile->user_id,
            'cell_id' => $cell->id,
        ]);

        $second->assertStatus(200);
        $data2 = $second->json();
        $this->assertTrue($data2['cooldown_active']);

        $profile->refresh();
        $this->assertSame(20, (int) $profile->intel);
    }
}

