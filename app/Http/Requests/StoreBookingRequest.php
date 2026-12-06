<?php

namespace App\Http\Requests;

use App\Support\WhatsApp;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxDate = now()->addDays(config('acku.max_days_ahead'))->toDateString();

        return [
            'submission_token' => ['required', 'string', 'max:64'],
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:' . config('acku.max_units')],
            'ac_type' => ['required', Rule::in(config('acku.ac_types'))],
            'ac_capacity' => ['required', Rule::in(config('acku.ac_capacities'))],
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25', function ($attribute, $value, $fail) {
                if (WhatsApp::normalize($value) === null) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 081234567890.');
                }
            }],
            'service_area_id' => ['required', 'integer', Rule::exists('service_areas', 'id')->where('is_active', true)],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'visit_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:' . $maxDate],
            'visit_time' => ['required', Rule::in(config('acku.time_slots'))],
            'complaint' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute tidak valid.',
            'string' => ':attribute tidak valid.',
            'exists' => ':attribute yang dipilih tidak tersedia.',
            'in' => ':attribute yang dipilih tidak valid.',
            'quantity.min' => 'Jumlah unit minimal 1.',
            'quantity.max' => 'Jumlah unit maksimal :max. Untuk jumlah lebih banyak, hubungi kami lewat WhatsApp.',
            'customer_name.min' => 'Nama minimal :min karakter.',
            'customer_name.max' => 'Nama maksimal :max karakter.',
            'address.min' => 'Alamat terlalu singkat. Tulis alamat selengkap mungkin.',
            'address.max' => 'Alamat maksimal :max karakter.',
            'complaint.max' => 'Catatan maksimal :max karakter.',
            'visit_date.date_format' => 'Format tanggal tidak valid.',
            'visit_date.after_or_equal' => 'Tanggal kunjungan tidak boleh sudah lewat.',
            'visit_date.before_or_equal' => 'Tanggal kunjungan maksimal ' . config('acku.max_days_ahead') . ' hari dari sekarang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'Layanan',
            'quantity' => 'Jumlah unit',
            'ac_type' => 'Jenis AC',
            'ac_capacity' => 'Kapasitas AC',
            'customer_name' => 'Nama',
            'customer_phone' => 'Nomor WhatsApp',
            'service_area_id' => 'Area layanan',
            'address' => 'Alamat',
            'visit_date' => 'Tanggal kunjungan',
            'visit_time' => 'Jam kunjungan',
            'complaint' => 'Catatan',
        ];
    }
}