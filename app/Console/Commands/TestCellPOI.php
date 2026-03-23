<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestCellPOI extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:cell-poi';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test fetching POIs for a cell';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = \App\Models\User::first();

        $cell = \App\Models\Cell::getOrCreateFromLatLng(42.5077900, 1.5210900, 200);

        $pois = $cell->pois();

        if ($pois->isEmpty()) {
            $poi = new \App\Models\PointOfInterest();
            $poi->cell_id = $cell->id;
            $poi->name = 'Test Intel Drop';
            $poi->slug = 'test-intel-drop';
            $poi->type = 'intel_drop';
            $poi->lat = 42.5077900;
            $poi->lng = 1.5210900;
            $poi->interaction_radius_m = 50;
            $poi->is_active = true;
            $poi->save();

            $pois = $cell->pois();
        }

        $this->info('cell_id: ' . $cell->id);
        $this->info('pois_count: ' . $pois->count());

        foreach ($pois as $poi) {
            $this->info('poi_id: ' . $poi->id);
            $this->info('name: ' . $poi->name);
            $this->info('type: ' . $poi->type);
            $this->info('interaction_radius_m: ' . $poi->interaction_radius_m);
        }

        return self::SUCCESS;
    }
}

