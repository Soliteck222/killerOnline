<?php

namespace App\Console\Commands;

use App\Models\Faction;
use App\Support\Factions;
use Illuminate\Console\Command;

class SeedTestFactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'seed:test-factions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or update test factions';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Migrate legacy slug (blue-vipers) to canonical (blue_vipers) if present.
        $legacy = Faction::where('slug', 'blue-vipers')->first();
        if ($legacy && ! Faction::where('slug', Factions::BLUE_VIPERS)->exists()) {
            $legacy->slug = Factions::BLUE_VIPERS;
            $legacy->save();
        }

        $definitions = [
            [
                'name' => 'Unit57',
                'slug' => Factions::UNIT57,
                'color' => '#22c55e',
                'description' => 'Operatives focused on control and field presence.',
            ],
            [
                'name' => 'Blue Vipers',
                'slug' => Factions::BLUE_VIPERS,
                'color' => '#3b82f6',
                'description' => 'Stealth and intelligence specialists.',
            ],
            [
                'name' => 'C3R',
                'slug' => Factions::C3R,
                'color' => '#ef4444',
                'description' => 'Irregular cell for high-risk operations.',
            ],
        ];

        foreach ($definitions as $data) {
            $faction = Faction::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'color' => $data['color'],
                    'description' => $data['description'],
                ]
            );

            $this->line(sprintf(
                '%d | %s | %s | %s',
                $faction->id,
                $faction->name,
                $faction->slug,
                $faction->color
            ));
        }

        return Command::SUCCESS;
    }
}

