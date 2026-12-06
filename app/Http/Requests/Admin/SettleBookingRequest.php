<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettleBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('service_price')) {
            $merged['service_price'] = $this->normalizeNominal($this->input('service_price'));
        }

        if (is_array($this->input('extras'))) {
            $extras = [];
            foreach ($this->input('extras') as $i => $row) {
                if (! is_array($row)) {
                    $extras[$i] = $row;
                    continue;
                }
                $extras[$i] = [
                    'name' => $row['name'] ?? null,
                    'amount' => array_key_exists('amount', $row)
                        ? $this->normalizeNominal($row['amount'])
                        : null,
                ];
            }
            $merged['extras'] = $extras;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    private function normalizeNominal(mixed $value): mixed
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return $value;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        // Terima angka dengan pemisah ribuan titik atau koma (mis. 30.000 atau 30,000).
        if (preg_match('/^\d[\d.,]*$/', $raw)) {
            return str_replace(['.', ','], '', $raw);
        }

        return $raw;
    }

    public function rules(): array
    {
        return [
            'service_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'extras' => ['nullable', 'array', 'max:10'],
            'extras.*.name' => ['nullable', 'string', 'max:100'],
            'extras.*.amount' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'completion_notes' => ['nullable', 'string', 'max:1000'],
            'price_confirmed' => ['accepted'],
            'cash_confirmed' => ['accepted'],
            'before_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'after_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $extras = $this->input('extras', []);
            if (! is_array($extras)) {
                return;
            }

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
            }
        });
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka (contoh: 30000, 30.000, atau 30,000).',
            'numeric' => ':attribute harus berupa angka.',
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
            'discount_percent' => 'Diskon (%)',
            'completion_notes' => 'Catatan penyelesaian',
        ];
    }
}