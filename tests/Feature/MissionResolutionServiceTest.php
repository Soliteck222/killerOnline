<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\IntelAlert;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\User;
use App\Services\MissionResolutionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissionResolutionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'mission-resolution-' . uniqid();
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

    private function makeUserWithProfile(Faction $faction): User
    {
        $user = User::create([
            'name' => 'Agent ' . $faction->name,
            'email' => 'mr-agent-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'MR-' . strtoupper($faction->slug),
            'energy' => 100,
        ]);

        return $user;
    }

    public function test_control_mission_increases_control_value(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        $mission = new Mission();
        $mission->title = 'Control Sector';
        $mission->briefing = 'Test control mission';
        $mission->type = 'secure';
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;
        $mission->meta = json_encode(['role' => 'control']);
        $mission->save();

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);
        $assignment->markAsCompleted();

        $control = CellControl::getOrCreateForCell($cell->id);
        $this->assertSame((int) $faction->id, (int) $control->controlling_faction_id);
        $this->assertSame(10, (int) $control->control_value);
    }

    public function test_sabotage_mission_reduces_control_and_can_neutralize(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $user = $this->makeUserWithProfile($attacker);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 60,
        ]);

        $mission = new Mission();
        $mission->title = 'Sabotage Sector';
        $mission->briefing = 'Test sabotage mission';
        $mission->type = 'sabotage';
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;
        $mission->meta = json_encode(['role' => 'sabotage']);
        $mission->save();

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);
        $assignment->markAsCompleted();

        $control = CellControl::getOrCreateForCell($cell->id);
        $this->assertSame((int) $defender->id, (int) $control->controlling_faction_id);
        $this->assertSame(45, (int) $control->control_value);
    }

    public function test_control_shift_creates_intel_alert(): void
    {
        $defender = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $attacker = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $user = $this->makeUserWithProfile($attacker);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => $defender->id,
            'control_value' => 5,
        ]);

        $mission = new Mission();
        $mission->title = 'Capture Sector';
        $mission->briefing = 'Test capture mission';
        $mission->type = 'secure';
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;
        $mission->meta = json_encode(['role' => 'control']);
        $mission->save();

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);
        $assignment->markAsCompleted();

        $this->assertTrue(
            IntelAlert::where('cell_id', $cell->id)->where('alert_type', 'control_shift')->exists()
        );
    }

    public function test_mission_not_resolved_twice(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        $mission = new Mission();
        $mission->title = 'Control Once';
        $mission->briefing = 'Test single resolution';
        $mission->type = 'secure';
        $mission->status = 'active';
        $mission->origin_cell_id = $cell->id;
        $mission->target_cell_id = $cell->id;
        $mission->reward_xp = 10;
        $mission->reward_points = 1;
        $mission->meta = json_encode(['role' => 'control']);
        $mission->save();

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);

        /** @var MissionResolutionService $resolver */
        $resolver = app(MissionResolutionService::class);

        $profile = AgentProfile::where('user_id', $user->id)->first();

        $resolver->resolve($assignment, $mission, $profile);
        $resolver->resolve($assignment, $mission, $profile);

        $control = CellControl::getOrCreateForCell($cell->id);
        $this->assertSame(10, (int) $control->control_value);
    }
}

