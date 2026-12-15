<?php

namespace App\Http\Requests;

use App\Services\ActivityLogService;
use Illuminate\Validation\Rule;

class ActivityLogFilterRequest extends ReportFilterRequest
{
    public function rules(): array
    {
        return [
            'dari' => ['bail', 'nullable', 'string', 'date_format:Y-m-d'],
            'sampai' => ['bail', 'nullable', 'string', 'date_format:Y-m-d'],
            'action' => ['bail', 'nullable', 'string', Rule::in(array_keys(ActivityLogService::LABELS))],
            'q' => ['bail', 'nullable', 'string', 'max:100'],
            'page' => ['bail', 'nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        if ($this->expectsJson()) parent::failedValidation($validator);
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            redirect()->route('activity-logs.index')->withErrors($validator)
        );
    }
}
