<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    /**
     * Hanya kolom isian pelanggan yang boleh mass-assign.
     * status, payment_status, harga final, teknisi, dll. hanya diubah lewat kode server.
     */
    protected $fillable = [
        'customer_name',
        'customer_phone',
        'service_id',
        'quantity',
        'ac_type',
        'ac_capacity',
        'visit_date',
        'visit_time',
        'service_area_id',
        'address',
        'complaint',
        'unit_price',
        'estimated_price',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'payment_status' => PaymentStatus::class,
            'visit_date' => 'date',
            'ac_capacity' => 'decimal:1',
            'unit_price' => 'integer',
            'estimated_price' => 'integer',
            'final_service_price' => 'integer',
            'final_discount' => 'integer',
            'final_total' => 'integer',
            'completed_at' => 'datetime',
            'paid_at' => 'datetime',
            'is_sample' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->code)) {
                $booking->code = static::generateCode();
            }
        });
    }

    /** Kode seperti ACKU-7K3PQ9 (tanpa huruf/angka yang mirip: I, O, 0, 1). */
    public static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'ACKU-' . $suffix;
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Lunas;
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceArea(): BelongsTo
    {
        return $this->belongsTo(ServiceArea::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function costItems(): HasMany
    {
        return $this->hasMany(BookingCostItem::class)->orderBy('id');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function whatsappLogs(): HasMany
    {
        return $this->hasMany(WhatsappDeliveryLog::class);
    }
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}