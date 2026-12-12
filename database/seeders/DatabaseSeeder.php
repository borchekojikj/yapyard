<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * What a new forum needs. For something to look at, run the DemoSeeder too.
     */
    public function run(): void
    {
        $this->call(CategorySeeder::class);
    }
}
