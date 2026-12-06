<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettleBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'service_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'extras' => ['nullable', 'array', 'max:10'],
            'extras.*.name' => ['nullable', 'string', 'max:100'],
            'extras.*.amount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'completion_notes' => ['nullable', 'string', 'max:1000'],
            'price_confirmed' => ['accepted'],
            'cash_confirmed' => ['accepted'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $extras = $this->input('extras', []);
            if (! is_array($extras)) {
                return;
            }

            $sum = (int) $this->input('service_price');

            foreach ($extras as $i => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $hasName = trim((string) ($row['name'] ?? '')) !== '';
                $amount = $row['amount'] ?? null;
                $hasAmount = $amount !== null && $amount !== '' && ! is_array($amount);

                if ($hasName && ! $hasAmount && ! $v->errors()->has("extras.$i.amount")) {
                    $v->errors()->add("extras.$i.amount", 'Isi nominal biaya tambahan.');
                }
                if (! $hasName && $hasAmount && ! $v->errors()->has("extras.$i.name")) {
                    $v->errors()->add("extras.$i.name", 'Isi nama biaya tambahan.');
                }
                if ($hasAmount) {
                    $sum += (int) $amount;
                }
            }

            if (! $v->errors()->has('discount') && $sum - (int) $this->input('discount', 0) < 0) {
                $v->errors()->add('discount', 'Diskon tidak boleh lebih besar dari total biaya.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat (tanpa titik atau koma).',
            'min.numeric' => ':attribute tidak boleh kurang dari :min.',
            'max.numeric' => ':attribute tidak boleh lebih dari :max.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.array' => 'Biaya tambahan maksimal :max baris.',
            'price_confirmed.accepted' => 'Centang dulu bahwa harga final sudah dikonfirmasi ke pelanggan.',
            'cash_confirmed.accepted' => 'Konfirmasi dulu bahwa uang tunai sudah diterima teknisi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_price' => 'Harga jasa',
            'extras.*.name' => 'Nama biaya tambahan',
            'extras.*.amount' => 'Nominal biaya tambahan',
            'discount' => 'Diskon',
            'completion_notes' => 'Catatan penyelesaian',
        ];
    }
}