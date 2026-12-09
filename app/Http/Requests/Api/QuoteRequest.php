<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'villa_slug' => ['required', 'string', 'max:170'],
            'checkin_date' => ['required', 'date_format:Y-m-d'],
            'checkout_date' => ['required', 'date_format:Y-m-d', 'after:checkin_date'],
            'jumlah_tamu' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'checkin_date.required' => 'Tanggal check-in wajib diisi.',
            'checkout_date.required' => 'Tanggal check-out wajib diisi.',
            'checkout_date.after' => 'Tanggal check-out harus setelah tanggal check-in.',
        ];
    }
}
