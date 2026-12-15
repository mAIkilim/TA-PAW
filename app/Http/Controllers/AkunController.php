<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function showPassword(): View
    {
        return view('akun.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => [...\App\Support\AuthInput::password(), 'current_password'],
            'password' => [...\App\Support\AuthInput::password(), 'min:8', 'confirmed'],
            'password_confirmation' => ['bail', 'required', 'string'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data) {
            $request->user()->update(['password' => $data['password']]);
            $request->user()->tokens()->delete();
            if (config('session.driver') === 'database') {
                \Illuminate\Support\Facades\DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))->where('user_id', $request->user()->id)
                    ->where('id', '!=', $request->session()->getId())->delete();
            }
        });
        $request->session()->put('password_hash_web', $request->user()->getAuthPassword());
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('pesanan.index')
            ->with('status', 'Kata sandi berhasil diganti.');
    }
}
