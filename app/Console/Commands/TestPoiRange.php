<?php

namespace App\Console\Commands;

use App\Models\Cell;
use App\Models\PointOfInterest;
use Illuminate\Console\Command;

class TestPoiRange extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:poi-range';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test POI range check';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cell = Cell::getOrCreateFromLatLng(42.5077900, 1.5210900, 200);

        $poi = PointOfInterest::where('slug', 'central-drop-alpha')->first();

        if (! $poi) {
            $poi = new PointOfInterest();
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

        $inRange = $poi->isWithinRange(42.5077900, 1.5210900);
        $outOfRange = $poi->isWithinRange(42.5100000, 1.5250000);

        $this->info('poi_id: ' . $poi->id);
        $this->info('slug: ' . $poi->slug);
        $this->info('interaction_radius_m: ' . $poi->interaction_radius_m);
        $this->info('in_range_result: ' . ($inRange ? 'true' : 'false'));
        $this->info('out_of_range_result: ' . ($outOfRange ? 'true' : 'false'));

        return self::SUCCESS;
    }
}

