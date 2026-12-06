<?php

namespace App\Http\Requests\Admin;

use App\Models\ChatbotKnowledgeItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatbotKnowledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $kataKunci = (string) $this->input('keywords', '');
        // Pemisah koma, titik koma, atau baris baru disatukan menjadi koma.
        $kataKunci = preg_replace('/\s*[,;\r\n]+\s*/', ', ', $kataKunci) ?? $kataKunci;
        $kataKunci = trim($kataKunci, " ,\t");

        $this->merge([
            'keywords' => $kataKunci,
            'answer' => str_replace("\r\n", "\n", (string) $this->input('answer', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(ChatbotKnowledgeItem::CATEGORIES))],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'question' => ['nullable', 'string', 'max:255'],
            'answer' => ['required', 'string', 'min:5', 'max:1500'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute tidak valid.',
            'category.in' => 'Kategori yang dipilih tidak valid.',
            'title.min' => 'Judul minimal :min karakter.',
            'title.max' => 'Judul maksimal :max karakter.',
            'question.max' => 'Pertanyaan maksimal :max karakter.',
            'answer.min' => 'Jawaban terlalu singkat (minimal :min karakter).',
            'answer.max' => 'Jawaban maksimal :max karakter. Pecah menjadi beberapa informasi kalau perlu.',
            'keywords.max' => 'Kata kunci maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category' => 'Kategori',
            'title' => 'Judul',
            'question' => 'Pertanyaan',
            'answer' => 'Jawaban',
            'keywords' => 'Kata kunci',
        ];
    }

    /** Data siap simpan. is_active diambil dari checkbox (kosong berarti nonaktif). */
    public function payload(): array
    {
        $data = $this->validated();
        $data['is_active'] = $this->boolean('is_active');
        $data['question'] = filled($data['question'] ?? null) ? trim($data['question']) : null;
        $data['keywords'] = filled($data['keywords'] ?? null) ? $data['keywords'] : null;

        return $data;
    }
}