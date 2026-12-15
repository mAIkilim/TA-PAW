<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicOrderController extends Controller
{
    public function confirmation(Request $request): Response
    {
        $code = $request->session()->get('last_booking_code');
        $order = is_string($code) ? Pesanan::with('konser', 'ticketType')->where('kode_pesanan', $code)->first() : null;

        return response()->view('pesanan-konfirmasi', ['order' => $order], $order ? 200 : 404)
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function tracking(Request $request): Response
    {
        $code = '';
        $order = null;
        $error = null;
        if ($request->isMethod('post')) {
            $input = $request->input('kode');
            $code = is_string($input) ? strtoupper(trim($input)) : '';
            if (preg_match('/^[A-Z0-9]{12}$/D', $code)) {
                $order = Pesanan::with('konser', 'ticketType')->where('kode_pesanan', $code)->first();
            }
            if (! $order) {
                $error = 'Kode pesanan tidak ditemukan.';
            }
        }

        return response()->view('pesanan-cek', compact('code', 'order', 'error'), $error ? 404 : 200)
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
