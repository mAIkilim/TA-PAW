<?php

namespace App\Http\Requests;

use App\Support\AuthInput;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return AuthInput::login();
    }

    protected function failedValidation(Validator $validator)
    {
        // Blade old('email') must never receive an array/object; never flash passwords.
        $email = $this->input('email');
        $this->replace(['email' => is_string($email) ? mb_substr($email, 0, 254) : '']);
        $this->container->make('request')->replace($this->all());
        parent::failedValidation($validator);
    }
}
