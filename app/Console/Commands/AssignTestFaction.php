<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Console\Command;

class AssignTestFaction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assign:test-faction';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign Unit57 faction to test agent profile';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::where('email', 'test@example.com')->first();

        if (! $user) {
            $this->error('User with email test@example.com not found.');

            return Command::FAILURE;
        }

        $profile = AgentProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            $this->error('Agent profile for test user not found.');

            return Command::FAILURE;
        }

        $faction = Faction::where('slug', 'unit57')->first();

        if (! $faction) {
            $this->error('Faction with slug unit57 not found.');

            return Command::FAILURE;
        }

        $profile->faction_id = $faction->id;
        $profile->save();

        $this->line(sprintf('profile_id: %d', $profile->id));
        $this->line(sprintf('user_id: %d', $profile->user_id));
        $this->line(sprintf('faction_id: %d', $faction->id));
        $this->line(sprintf('faction_name: %s', $faction->name));
        $this->line(sprintf('faction_slug: %s', $faction->slug));

        return Command::SUCCESS;
    }
}

