<?php

namespace Database\Seeders;

use App\Models\Technician;
use Illuminate\Database\Seeder;

class TechnicianSeeder extends Seeder
{
    /** Nama CONTOH. Nomor sengaja dikosongkan (tidak mengarang nomor operasional). */
    public function run(): void
    {
        foreach (['Budi Santoso', 'Andi Pratama', 'Siti Rahma'] as $name) {
            Technician::updateOrCreate(
                ['name' => $name],
                ['phone' => null, 'show_phone' => false, 'is_active' => true, 'is_sample' => true]
            );
        }
    }
}