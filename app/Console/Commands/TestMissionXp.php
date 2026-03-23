<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\User;
use Illuminate\Console\Command;

class TestMissionXp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:mission-xp';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test mission completion adds XP to agent profile';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::first();

        if (! $user) {
            $this->error('No users found');

            return self::FAILURE;
        }

        $profile = AgentProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            $this->error('No AgentProfile found for user ID ' . $user->id);

            return self::FAILURE;
        }

        $mission = Mission::first();

        if (! $mission) {
            $this->error('No missions found');

            return self::FAILURE;
        }

        $assignment = MissionAssignment::assignToUser($mission->id, $user->id);

        if ($assignment->status === 'completed') {
            $assignment->status = 'assigned';
            $assignment->completed_at = null;
            $assignment->save();
        }

        $xpBefore = (int) $profile->xp;
        $levelBefore = (int) $profile->level;

        $assignment->markAsCompleted();

        $profile->refresh();

        $this->info('profile_id: ' . $profile->id);
        $this->info('xp_before: ' . $xpBefore);
        $this->info('xp_after: ' . $profile->xp);
        $this->info('level_before: ' . $levelBefore);
        $this->info('level_after: ' . $profile->level);
        $this->info('assignment_status: ' . $assignment->status);
        $this->info('mission_reward_xp: ' . $mission->reward_xp);

        return self::SUCCESS;
    }
}

