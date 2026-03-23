<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestWorldScan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:world-scan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test world scanner';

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

        $scanner = new \App\Services\WorldScanner();

        $result = $scanner->scan($user->id, 42.50779, 1.52109, true);

        $this->info('cell_id: ' . $result['cell_id']);
        $this->info('pois_total: ' . $result['pois_total']);
        $this->info('visited: ' . ($result['visited'] ? 'true' : 'false'));

        $this->info('POIs in range:');

        foreach ($result['pois_in_range'] as $poi) {
            $this->info('id: ' . $poi['id']);
            $this->info('name: ' . $poi['name']);
            $this->info('type: ' . $poi['type']);
            $this->info('radius: ' . $poi['radius']);
        }

        $this->info('missions_total: ' . $result['missions_total']);

        $this->info('Missions:');

        foreach ($result['missions'] as $mission) {
            $this->info('id: ' . $mission['id']);
            $this->info('title: ' . $mission['title']);
            $this->info('type: ' . $mission['type']);
            $this->info('status: ' . $mission['status']);
            $this->info('reward_xp: ' . $mission['reward_xp']);
            $this->info('reward_points: ' . $mission['reward_points']);
            $this->info('poi_id: ' . $mission['poi_id']);
            $this->info('assignment_id: ' . ($mission['assignment_id'] ?? 'null'));
            $this->info('assignment_status: ' . ($mission['assignment_status'] ?? 'null'));
        }

        return self::SUCCESS;
    }
}

