<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestIntelReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:intel-report';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test creating an intel report';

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

        $report = \App\Models\IntelReport::createReport(
            $user->id,
            'Movimiento sospechoso detectado',
            'Se detectó actividad inusual cerca del punto de entrega.',
            42.5077900,
            1.5210900,
            $cell->id,
            $poi->id,
            'field_report'
        );

        $this->info('report_id: ' . $report->id);
        $this->info('user_id: ' . $report->user_id);
        $this->info('cell_id: ' . $report->cell_id);
        $this->info('poi_id: ' . $report->poi_id);
        $this->info('category: ' . $report->category);
        $this->info('title: ' . $report->title);
        $this->info('reported_at: ' . $report->reported_at);
        $this->info('is_verified: ' . ($report->is_verified ? 'true' : 'false'));

        return self::SUCCESS;
    }
}

