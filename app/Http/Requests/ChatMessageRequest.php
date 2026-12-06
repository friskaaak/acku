<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:' . (int) config('chatbot.max_message_length', 300)],
            'new_conversation' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Tulis pertanyaanmu dulu, ya.',
            'message.string' => 'Tulis pertanyaanmu dulu, ya.',
            'message.max' => 'Pesanmu terlalu panjang. Maksimal :max karakter.',
        ];
    }

    /** Respons JSON dengan format yang sama seperti jawaban biasa. */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => (string) $validator->errors()->first(),
            'actions' => [],
            'needs_admin' => false,
            'source' => 'validation',
        ], 422));
    }
}