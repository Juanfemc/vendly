<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTikTokPixelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tiktok_pixel_id' => trim((string) $this->input('tiktok_pixel_id', '')) ?: null,
            'tiktok_events_api_token' => trim((string) $this->input('tiktok_events_api_token', '')) ?: null,
            'tiktok_test_event_code' => trim((string) $this->input('tiktok_test_event_code', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'store_id' => ['nullable', 'integer'],
            'clear_tiktok_events_api_token' => ['nullable', 'boolean'],
            'tiktok_pixel_id' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'tiktok_events_api_token' => ['nullable', 'string', 'max:2000'],
            'tiktok_test_event_code' => ['nullable', 'string', 'max:100'],
        ];
    }
}
