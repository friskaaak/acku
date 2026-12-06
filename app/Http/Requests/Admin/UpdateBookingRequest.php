<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Selesai & Lunas sengaja tidak ada: hanya lewat proses pelunasan.
            'status' => ['required', Rule::in([
                BookingStatus::Diterima->value,
                BookingStatus::Dikonfirmasi->value,
                BookingStatus::TeknisiMenuju->value,
                BookingStatus::SedangDikerjakan->value,
                BookingStatus::Dibatalkan->value,
            ])],
            'technician_id' => ['nullable', 'integer', 'exists:technicians,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Pilih status pesanan.',
            'status.in' => 'Status yang dipilih tidak valid. Status Selesai & Lunas hanya lewat proses pelunasan.',
            'technician_id.exists' => 'Teknisi yang dipilih tidak ditemukan.',
            'note.max' => 'Catatan maksimal :max karakter.',
        ];
    }
}