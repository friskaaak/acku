<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ServiceArea;

class PageController extends Controller
{
    public function faq()
    {
        return view('pages.faq', ['areas' => $this->areas()]);
    }

    public function contact()
    {
        return view('pages.contact', ['areas' => $this->areas()]);
    }

    public function about()
    {
        return view('pages.about', [
            'values' => array_slice(config('values.items'), 0, 3),
            // Data contoh dari seeder tidak dihitung sebagai statistik nyata.
            'totalOrders' => Booking::where('is_sample', false)->count(),
            'paidOrders' => Booking::where('is_sample', false)
                ->where('payment_status', PaymentStatus::Lunas->value)
                ->count(),
        ]);
    }

    private function areas()
    {
        return ServiceArea::where('is_active', true)->orderBy('name')->get();
    }
}