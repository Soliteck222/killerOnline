<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestMissionCompleteApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:mission-complete-api';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the /api/missions/complete endpoint';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $assignment = \App\Models\MissionAssignment::first();

        if (! $assignment) {
            $this->error('No mission assignments found');

            return self::FAILURE;
        }

        $response = Http::post('http://127.0.0.1:8000/api/missions/complete', [
            'assignment_id' => $assignment->id,
        ]);

        $this->info($response->body());

        return self::SUCCESS;
    }
}

