<?php

namespace App\Http\Middleware;

use App\Models\Pesanan;
use App\Support\BookingAction;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class BookingRateLimit
{
    public function handle($request, $next)
    {
        $replay = false;
        try {
            $input = $request->all();
            $input['action_key'] ??= $request->header('Idempotency-Key');
            $concert = $request->route('konser');
            $id = $concert instanceof \App\Models\Konser ? $concert->id : (int) $concert;
            $payload = BookingAction::canonical($id, $input);
            $order = Pesanan::where('booking_key_hash', hash('sha256', $payload['action_key']))->first();
            $replay = $order && hash_equals($order->booking_fingerprint ?? '', BookingAction::fingerprint($payload));
        } catch (ValidationException) {
            // The form request still produces the normal field validation response.
        }
        $key = 'booking:'.($replay ? 'replay:' : 'new:').$request->ip();
        if (RateLimiter::tooManyAttempts($key, $replay ? 60 : 20)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json(['message' => 'Terlalu banyak permintaan. Coba kembali sebentar lagi.'], 429)
                ->header('Retry-After', $seconds)->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        }
        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
