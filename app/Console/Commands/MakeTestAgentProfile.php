<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
use App\Models\User;
use Illuminate\Console\Command;

class MakeTestAgentProfile extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:test-agent-profile';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or show a test agent profile';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::where('email', 'test@example.com')->first();

        if (! $user) {
            $this->error('Test user with email test@example.com not found.');

            return self::FAILURE;
        }

        $profile = AgentProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            $profile = new AgentProfile();
            $profile->user_id = $user->id;
            $profile->codename = 'agent-test-1';
            $profile->alias = 'Test Agent';
            $profile->level = 1;
            $profile->xp = 0;
            $profile->energy = 100;
            $profile->is_admin = false;
            $profile->save();
        }

        $this->info('profile_id: ' . $profile->id);
        $this->info('user_id: ' . $profile->user_id);
        $this->info('codename: ' . $profile->codename);
        $this->info('alias: ' . $profile->alias);
        $this->info('level: ' . $profile->level);
        $this->info('xp: ' . $profile->xp);
        $this->info('energy: ' . $profile->energy);

        return self::SUCCESS;
    }
}

