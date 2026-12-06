<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceArea;
use App\Models\Technician;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $stats = [
            'pending_count' => Booking::where('status', BookingStatus::Diterima->value)->count(),
            'in_progress_count' => Booking::where('status', BookingStatus::SedangDikerjakan->value)->count(),
            'today_visits' => Booking::where('visit_date', $today)
                ->where('status', '!=', BookingStatus::Dibatalkan->value)
                ->count(),
            'today_revenue' => (int) Booking::where('payment_status', PaymentStatus::Lunas->value)
                ->whereDate('paid_at', $today)
                ->sum('final_total'),
            'month_revenue' => (int) Booking::where('payment_status', PaymentStatus::Lunas->value)
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('final_total'),
            'month_paid_count' => Booking::where('payment_status', PaymentStatus::Lunas->value)
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->count(),
        ];

        $todayBookings = Booking::with(['service', 'serviceArea', 'technician', 'whatsappLogs'])
            ->where('visit_date', $today)
            ->whereIn('status', [
                BookingStatus::Diterima->value,
                BookingStatus::Dikonfirmasi->value,
                BookingStatus::TeknisiMenuju->value,
                BookingStatus::SedangDikerjakan->value,
            ])
            ->orderBy('visit_time')
            ->orderBy('id')
            ->get();

        $summary = [
            'active_technicians' => Technician::where('is_active', true)->count(),
            'total_technicians' => Technician::count(),
            'active_services' => Service::where('is_active', true)->count(),
            'active_areas' => ServiceArea::where('is_active', true)->count(),
            'visible_reviews' => Review::where('is_visible', true)->count(),
        ];

        return view('admin.dashboard.index', [
            'stats' => $stats,
            'todayBookings' => $todayBookings,
            'summary' => $summary,
        ]);
    }
}