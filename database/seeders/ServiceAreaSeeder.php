<?php

namespace Database\Seeders;

use App\Models\ServiceArea;
use Illuminate\Database\Seeder;

class ServiceAreaSeeder extends Seeder
{
    /** Semua area di bawah ini CONTOH. Ganti lewat HeidiSQL/admin sesuai area operasional sebenarnya. */
    public function run(): void
    {
        foreach (['Coblong', 'Sukajadi', 'Cicendo', 'Lengkong'] as $name) {
            ServiceArea::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'is_sample' => true]
            );
        }
    }
}