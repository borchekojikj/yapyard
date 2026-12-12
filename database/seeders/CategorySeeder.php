<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds. Running it again adds nothing twice.
     */
    public function run(): void
    {
        foreach (['General', 'Entertainment', 'Sports', 'Movies', 'Politics', 'Cars'] as $title) {
            Category::firstOrCreate(['title' => $title]);
        }
    }
}
