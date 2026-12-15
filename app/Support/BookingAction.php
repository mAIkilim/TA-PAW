<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

final class BookingAction
{
    public static function rules(): array
    {
        return [
            'action_key' => ['required', 'string', 'uuid:4'],
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'ticket_type_id' => ['required', 'integer', 'min:1'],
            // The current purchase cap is checked AFTER replay lookup in the service.
            'jumlah' => ['required', 'integer', 'min:1'],
        ];
    }

    public static function canonical(int $concertId, array $input): array
    {
        $data = Validator::make($input, self::rules(), [
            'action_key.required' => 'Kunci aksi pemesanan wajib disertakan. Muat ulang formulir untuk memulai pemesanan baru.',
            'action_key.uuid' => 'Kunci aksi pemesanan harus berupa UUID v4 yang valid.',
        ])->validate();

        return [
            'version' => 1,
            'konser_id' => $concertId,
            'ticket_type_id' => (int) $data['ticket_type_id'],
            'nama_pemesan' => trim($data['nama_pemesan']),
            'email' => strtolower(trim($data['email'])),
            'jumlah' => (int) $data['jumlah'],
            'action_key' => strtolower($data['action_key']),
        ];
    }

    public static function fingerprint(array $payload): string
    {
        $key = $payload['action_key'];
        unset($payload['action_key']);

        // A stolen database hash alone cannot be used to dictionary-guess customer details.
        return hash_hmac('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $key);
    }
}
