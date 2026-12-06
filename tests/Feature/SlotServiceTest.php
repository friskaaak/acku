<?php

namespace Tests\Feature;

use App\Services\SlotService;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class SlotServiceTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_slot_penuh_ketika_semua_teknisi_aktif_terpakai(): void
    {
        $this->makeTechnician(['is_active' => true]);
        $this->makeTechnician(['is_active' => true]);
        $this->makeTechnician(['is_active' => false]);

        $besok = now()->addDay();
        $tanggal = $besok->toDateString();
        $jam = '09.00';

        $this->makeBooking(['visit_date' => $tanggal, 'visit_time' => $jam]);
        $this->assertTrue(app(SlotService::class)->isAvailable($besok, $jam));

        $this->makeBooking(['visit_date' => $tanggal, 'visit_time' => $jam]);
        $this->assertFalse(app(SlotService::class)->isAvailable($besok, $jam));
    }

    public function test_endpoint_slots_json_mengembalikan_status_ketersediaan(): void
    {
        $this->makeTechnician(['is_active' => true]);
        $tanggal = $this->tomorrowDate();

        $this->makeBooking(['visit_date' => $tanggal, 'visit_time' => '09.00']);

        $this->getJson(route('bookings.slots', ['tanggal' => $tanggal]))
            ->assertOk()
            ->assertJsonPath('date', $tanggal)
            ->assertSee('09.00')
            ->assertSee('11.00');
    }
}