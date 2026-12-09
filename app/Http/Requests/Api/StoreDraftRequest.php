<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreDraftRequest extends FormRequest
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
            'jumlah_tamu' => ['required', 'integer', 'min:1', 'max:100'],
            'nama' => ['required', 'string', 'min:2', 'max:120'],
            'wa_number' => ['required', 'string', 'min:8', 'max:25'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'website_url' => ['nullable', 'string', 'max:0'], // Honeypot anti-bot
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'checkin_date.required' => 'Tanggal check-in wajib dipilih.',
            'checkout_date.required' => 'Tanggal check-out wajib dipilih.',
            'checkout_date.after' => 'Tanggal check-out harus setelah check-in.',
            'jumlah_tamu.required' => 'Jumlah tamu wajib diisi.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'wa_number.required' => 'Nomor WhatsApp wajib diisi.',
            'website_url.max' => 'Permintaan ditolak oleh sistem keamanan.',
        ];
    }
}
