<?php

namespace App\Support;

final class AuthInput
{
    public static function password(): array
    {
        return ['bail', 'required', 'string', function ($attribute, $value, $fail) {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Kata sandi maksimal 72 byte dan tidak boleh memuat karakter null.');
            }
        }];
    }

    public static function login(): array
    {
        return ['email' => ['bail', 'required', 'string', 'max:254', 'email'], 'password' => self::password()];
    }
}
