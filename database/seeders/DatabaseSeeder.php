<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ServiceSeeder::class,
            ServiceAreaSeeder::class,
            TechnicianSeeder::class,
            BookingSeeder::class,
            ChatbotKnowledgeSeeder::class,
        ]);
    }
}