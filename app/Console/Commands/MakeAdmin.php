<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'forum:make-admin {email : The email address of a registered member}';

    protected $description = 'Make a registered member an admin';

    public function handle(): int
    {
        $user = User::whereNull('erased_at')->where('email', $this->argument('email'))->first();

        if (!$user) {
            $this->error('No member has that email address. Register on the site first.');

            return self::FAILURE;
        }

        $user->forceFill(['role_id' => 2, 'suspended_at' => null])->save();
        $this->info("{$user->name} is an admin now.");

        return self::SUCCESS;
    }
}
