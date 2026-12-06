<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use Tests\Concerns\BuildsAckuData;
use Tests\Concerns\SafeRefreshDatabase;
use Tests\TestCase;

class AdminAuthDanPesananTest extends TestCase
{
    use SafeRefreshDatabase;
    use BuildsAckuData;

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_admin(): void
    {
        $this->get(route('admin.bookings.index'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Masuk Admin')
            ->assertSee('Kembali ke Beranda')
            ->assertSee(route('home'));
    }

    public function test_admin_dapat_login_dan_logout(): void
    {
        $admin = $this->makeAdmin([
            'username' => 'adminutama',
            'password' => 'rahasia123',
        ]);

        $this->post(route('admin.login.submit'), [
            'username' => 'adminutama',
            'password' => 'salah',
        ])->assertSessionHasErrors('login');

        $this->post(route('admin.login.submit'), [
            'username' => 'adminutama',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.bookings.index'));

        $this->assertAuthenticatedAs($admin);

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_admin_dapat_mengubah_status_dan_menugaskan_teknisi(): void
    {
        $admin = $this->admin();
        $teknisi = $this->makeTechnician(['name' => 'Pak Hendra']);
        $booking = $this->makeBooking();

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['q' => $booking->code]))
            ->assertOk()
            ->assertSee($booking->code);

        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $booking), [
                'status' => BookingStatus::Dikonfirmasi->value,
                'technician_id' => $teknisi->id,
                'note' => 'Jadwal dikonfirmasi via WA.',
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $booking->refresh();
        $this->assertSame(BookingStatus::Dikonfirmasi, $booking->status);
        $this->assertSame($teknisi->id, $booking->technician_id);
    }

    public function test_admin_tidak_bisa_mengubah_status_langsung_ke_selesai_lunas(): void
    {
        $admin = $this->admin();
        $booking = $this->makeBooking();

        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $booking), [
                'status' => BookingStatus::SelesaiLunas->value,
            ])
            ->assertSessionHasErrors('status');
    }
}