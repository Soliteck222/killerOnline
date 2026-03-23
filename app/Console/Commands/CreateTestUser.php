<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateTestUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:test-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a test user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $existing = User::where('email', 'test@example.com')->first();

        if ($existing) {
            $this->info('Test user already exists:');
            $this->info('id: ' . $existing->id);
            $this->info('name: ' . $existing->name);
            $this->info('email: ' . $existing->email);

            return self::SUCCESS;
        }

        $user = new User();
        $user->name = 'Test User';
        $user->email = 'test@example.com';
        $user->password = bcrypt('password123');
        $user->save();

        $this->info('Test user created:');
        $this->info('id: ' . $user->id);
        $this->info('name: ' . $user->name);
        $this->info('email: ' . $user->email);

        return self::SUCCESS;
    }
}

