<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\ServiceArea;
use Illuminate\Database\Seeder;

class ServiceAreaSeeder extends Seeder
{
    public function run(): void
    {
        $officialAreas = ['Warureja', 'Suradadi'];
        $created = [];

        foreach ($officialAreas as $name) {
            $created[] = ServiceArea::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'is_sample' => false]
            );
        }

        // Alihkan pesanan lama (jika ada) ke Warureja sebelum menghapus area contoh lama
        $oldAreas = ServiceArea::whereNotIn('name', $officialAreas)->get();
        if ($oldAreas->isNotEmpty()) {
            Booking::whereIn('service_area_id', $oldAreas->pluck('id'))
                ->update(['service_area_id' => $created[0]->id]);

            ServiceArea::whereIn('id', $oldAreas->pluck('id'))->delete();
        }
    }
}