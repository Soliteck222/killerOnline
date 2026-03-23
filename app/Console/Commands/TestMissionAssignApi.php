<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestMissionAssignApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:mission-assign-api';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the /api/missions/assign endpoint';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = \App\Models\User::first();
        $mission = \App\Models\Mission::first();

        if (! $user) {
            $this->error('No users found');

            return self::FAILURE;
        }

        if (! $mission) {
            $this->error('No missions found');

            return self::FAILURE;
        }

        $response = Http::post('http://127.0.0.1:8000/api/missions/assign', [
            'user_id' => $user->id,
            'mission_id' => $mission->id,
        ]);

        $this->info($response->body());

        return self::SUCCESS;
    }
}

