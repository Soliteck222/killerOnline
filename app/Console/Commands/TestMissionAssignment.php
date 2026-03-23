<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestMissionAssignment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:mission-assignment';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test mission assignment to user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = \App\Models\User::first();

        if (! $user) {
            $this->error('No users found');

            return self::FAILURE;
        }

        $cell = \App\Models\Cell::getOrCreateFromLatLng(42.5077900, 1.5210900, 200);

        $poi = \App\Models\PointOfInterest::where('slug', 'central-drop-alpha')->first();

        if (! $poi) {
            $poi = new \App\Models\PointOfInterest();
            $poi->cell_id = $cell->id;
            $poi->name = 'Central Drop Alpha';
            $poi->slug = 'central-drop-alpha';
            $poi->type = 'intel_drop';
            $poi->lat = 42.5077900;
            $poi->lng = 1.5210900;
            $poi->interaction_radius_m = 50;
            $poi->is_active = true;
            $poi->save();
        }

        $mission = \App\Models\Mission::where('title', 'Reconocimiento del Sector Alpha')->first();

        if (! $mission) {
            $mission = new \App\Models\Mission();
            $mission->title = 'Reconocimiento del Sector Alpha';
            $mission->briefing = 'Llega al punto de entrega, confirma presencia y transmite informe.';
            $mission->type = 'scout';
            $mission->status = 'active';
            $mission->origin_cell_id = $cell->id;
            $mission->target_cell_id = $cell->id;
            $mission->poi_id = $poi->id;
            $mission->reward_xp = 100;
            $mission->reward_points = 20;
            $mission->save();
        }

        $assignment = \App\Models\MissionAssignment::assignToUser($mission->id, $user->id);

        $this->info('assignment_id: ' . $assignment->id);
        $this->info('mission_id: ' . $assignment->mission_id);
        $this->info('user_id: ' . $assignment->user_id);
        $this->info('status: ' . $assignment->status);
        $this->info('assigned_at: ' . $assignment->assigned_at);

        return self::SUCCESS;
    }
}

