<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class RemoveDemo extends Command
{
    protected $signature = 'forum:remove-demo';

    protected $description = 'Remove the demo members with everything they posted';

    public function handle(): int
    {
        $members = User::where('email', 'like', '%' . DemoSeeder::EMAIL_DOMAIN)->get();
        $members->each->erase();
        $this->info("Removed {$members->count()} demo members. Categories stay.");

        return self::SUCCESS;
    }
}
