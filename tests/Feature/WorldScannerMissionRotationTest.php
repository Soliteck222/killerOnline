<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\CellControl;
use App\Models\Faction;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\User;
use App\Services\ProceduralMissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorldScannerMissionRotationTest extends TestCase
{
    use RefreshDatabase;

    private function makeCell(): Cell
    {
        $cell = new Cell();
        $cell->cell_key = 'mission-rotation-' . uniqid();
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
            'name' => 'Rotation Agent ' . $faction->name,
            'email' => 'rotation-' . $faction->slug . '@example.com',
            'password' => bcrypt('password'),
        ]);

        AgentProfile::create([
            'user_id' => $user->id,
            'faction_id' => $faction->id,
            'codename' => 'ROT-' . strtoupper($faction->slug),
            'energy' => 100,
        ]);

        return $user;
    }

    public function test_old_procedural_mission_is_archived_and_regenerated(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        /** @var ProceduralMissionService $service */
        $service = app(ProceduralMissionService::class);

        // Forzar creación de una misión procedural.
        $original = $service->ensureProceduralMission($cell, $user->id);
        $this->assertNotNull($original);

        // Envejecer la misión más allá del umbral de caducidad.
        $meta = json_decode($original->meta ?? '{}', true) ?: [];
        $meta['generated_at'] = Carbon::now()->subMinutes(30)->toIso8601String();
        $original->meta = json_encode($meta);
        $original->created_at = Carbon::now()->subMinutes(30);
        $original->save();
        $agentProfile = AgentProfile::where('user_id', $user->id)->first();
        $service->rotateProceduralMissions($cell, $agentProfile);

        // Asegurar que se genera otra misión válida.
        $new = $service->ensureProceduralMission($cell, $user->id);
        $this->assertNotNull($new);

        $original->refresh();
        $this->assertSame('archived', $original->status);

        $this->assertSame('active', $new->status);
        $this->assertNotSame($original->id, $new->id);
    }

    public function test_context_change_archives_incoherent_procedural_mission(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $enemy = Faction::create(['name' => 'C3R', 'slug' => 'c3r', 'color' => '#ef4444']);

        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        // Comienza como neutral.
        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        /** @var ProceduralMissionService $service */
        $service = app(ProceduralMissionService::class);
        $mission = $service->ensureProceduralMission($cell, $user->id);
        $this->assertNotNull($mission);

        // Forzar contexto previo en meta.
        $meta = json_decode($mission->meta ?? '{}', true) ?: [];
        $meta['procedural'] = true;
        $meta['procedural_context'] = 'own';
        $mission->meta = json_encode($meta);
        $mission->save();

        // Cambiar contexto territorial a enemigo.
        $control = CellControl::getOrCreateForCell($cell->id);
        $control->controlling_faction_id = $enemy->id;
        $control->control_value = 80;
        $control->save();

        $agentProfile = AgentProfile::where('user_id', $user->id)->first();
        $service->rotateProceduralMissions($cell, $agentProfile);

        $mission->refresh();
        $this->assertSame('archived', $mission->status);
    }

    public function test_assigned_procedural_mission_is_not_archived_automatically(): void
    {
        $faction = Faction::create(['name' => 'Unit57', 'slug' => 'unit57', 'color' => '#22c55e']);
        $user = $this->makeUserWithProfile($faction);
        $cell = $this->makeCell();

        CellControl::create([
            'cell_id' => $cell->id,
            'controlling_faction_id' => null,
            'control_value' => 0,
        ]);

        /** @var ProceduralMissionService $service */
        $service = app(ProceduralMissionService::class);
        $mission = $service->ensureProceduralMission($cell, $user->id);
        $this->assertNotNull($mission);

        // Marcar como procedural antigua (por si en el futuro cambia la generación).
        $meta = json_decode($mission->meta ?? '{}', true) ?: [];
        $meta['procedural'] = true;
        $meta['procedural_context'] = 'neutral';
        $meta['generated_at'] = Carbon::now()->subMinutes(30)->toIso8601String();
        $mission->meta = json_encode($meta);
        $mission->created_at = Carbon::now()->subMinutes(30);
        $mission->save();

        // Asignar misión al usuario sin depender de fillable.
        $assignment = new MissionAssignment();
        $assignment->mission_id = $mission->id;
        $assignment->user_id = $user->id;
        $assignment->status = 'assigned';
        $assignment->assigned_at = Carbon::now();
        $assignment->save();

        $agentProfile = AgentProfile::where('user_id', $user->id)->first();
        $service->rotateProceduralMissions($cell, $agentProfile);

        $mission->refresh();
        $this->assertSame('active', $mission->status);
    }
}

