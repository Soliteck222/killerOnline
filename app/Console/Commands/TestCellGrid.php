<?php

namespace App\Console\Commands;

use App\Models\Cell;
use Illuminate\Console\Command;

class TestCellGrid extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:cell-grid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test cell grid creation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cell = Cell::getOrCreateFromLatLng(42.5077900, 1.5210900, 200);

        $this->info('id: ' . $cell->id);
        $this->info('cell_key: ' . $cell->cell_key);
        $this->info('grid_x: ' . $cell->grid_x);
        $this->info('grid_y: ' . $cell->grid_y);
        $this->info('size_m: ' . $cell->size_m);
        $this->info('center_lat: ' . $cell->center_lat);
        $this->info('center_lng: ' . $cell->center_lng);
        $this->info('min_lat: ' . $cell->min_lat);
        $this->info('max_lat: ' . $cell->max_lat);
        $this->info('min_lng: ' . $cell->min_lng);
        $this->info('max_lng: ' . $cell->max_lng);

        return self::SUCCESS;
    }
}

