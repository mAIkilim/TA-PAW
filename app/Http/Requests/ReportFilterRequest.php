<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authentication and API abilities are enforced by route middleware.
    }

    public function rules(): array
    {
        return [
            'status' => ['bail', 'nullable', 'string', Rule::in(['menunggu_bayar', 'lunas', 'batal'])],
            'dari' => ['bail', 'nullable', 'string', 'date_format:Y-m-d'],
            'sampai' => ['bail', 'nullable', 'string', 'date_format:Y-m-d'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $validator->errors()->hasAny(['dari', 'sampai']) && $this->filled('dari') && $this->filled('sampai') && $this->input('sampai') < $this->input('dari')) {
                $validator->errors()->add('sampai', 'Tanggal akhir harus sama atau setelah tanggal awal.');
            }
        });
    }

    protected function failedValidation(Validator $validator)
    {
        if ($this->is('api/*') || $this->expectsJson()) {
            parent::failedValidation($validator);
        }
        // Redirect to a clean URL, never back to the invalid GET query in a loop.
        throw new HttpResponseException(redirect()->route('laporan.index')->withErrors($validator));
    }
}
