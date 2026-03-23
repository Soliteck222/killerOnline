<?php

namespace App\Console\Commands;

use App\Models\AgentProfile;
use App\Models\Faction;
use App\Models\User;
use Illuminate\Console\Command;

class SetTestFaction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'set:test-faction {slug}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign a faction to the test agent profile';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $slug = (string) $this->argument('slug');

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

        $faction = Faction::where('slug', $slug)->first();

        if (! $faction) {
            $this->error("Faction with slug '{$slug}' not found.");

            $this->line('Available factions:');
            Faction::query()
                ->orderBy('id')
                ->get(['id', 'name', 'slug', 'color'])
                ->each(function (Faction $available) {
                    $this->line(sprintf(
                        '%d | %s | %s | %s',
                        $available->id,
                        $available->name,
                        $available->slug,
                        $available->color
                    ));
                });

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

