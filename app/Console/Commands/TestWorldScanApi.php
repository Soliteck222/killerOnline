<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestWorldScanApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:world-scan-api';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the /api/world-scan endpoint';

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

        $response = Http::post('http://127.0.0.1:8000/api/world-scan', [
            'user_id' => $user->id,
            'lat' => 42.50779,
            'lng' => 1.52109,
        ]);

        $this->info($response->body());

        return self::SUCCESS;
    }
}

