<?php

namespace App\Http\Requests;

use App\Support\BookingAction;
use Illuminate\Foundation\Http\FormRequest;

class PesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return BookingAction::rules();
    }

    protected function prepareForValidation(): void
    {
        $header = $this->header('Idempotency-Key');
        if ($header && ! $this->has('action_key')) {
            $this->merge(['action_key' => $header]);
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $header = $this->header('Idempotency-Key');
            if ($header && is_string($this->input('action_key'))
                && strtolower($header) !== strtolower($this->input('action_key'))) {
                $validator->errors()->add('action_key', 'Header dan field kunci aksi pemesanan harus sama.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'action_key.required' => 'Kunci aksi pemesanan wajib disertakan. Muat ulang formulir untuk memulai pemesanan baru.',
            'action_key.uuid' => 'Kunci aksi pemesanan harus berupa UUID v4 yang valid.',
        ];
    }
}
