<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestMissionComplete extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:mission-complete';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test completing a mission assignment';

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

        $assignment = \App\Models\MissionAssignment::first();

        if (! $assignment) {
            $this->error('No mission assignments found');

            return self::FAILURE;
        }

        $assignment->markAsCompleted();

        $this->info('assignment_id: ' . $assignment->id);
        $this->info('mission_id: ' . $assignment->mission_id);
        $this->info('user_id: ' . $assignment->user_id);
        $this->info('status: ' . $assignment->status);
        $this->info('assigned_at: ' . $assignment->assigned_at);
        $this->info('completed_at: ' . $assignment->completed_at);

        return self::SUCCESS;
    }
}

