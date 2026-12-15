<?php

namespace App\Http\Controllers;

use App\Models\Promotor;
use App\Services\AdminCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotorController extends Controller
{
    public function index(): View
    {
        $daftarPromotor = Promotor::withCount('konsers')->orderBy('nama')->get();
        return view('promotor', compact('daftarPromotor'));
    }

    public function create(): View
    {
        return view('promotor-create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kontak' => ['required', 'string', 'max:255'],
        ]);

        app(AdminCatalogService::class)->create(Promotor::class, $data);

        return redirect()->route('promotor.index')
            ->with('success', 'Promotor berhasil ditambahkan.');
    }

    public function edit($id): View
    {
        $promotor = Promotor::findOrFail($id);
        return view('promotor-edit', compact('promotor'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $promotor = Promotor::findOrFail($id);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kontak' => ['required', 'string', 'max:255'],
        ]);

        app(AdminCatalogService::class)->update($promotor, $data);

        return redirect()->route('promotor.index')
            ->with('success', 'Promotor berhasil diubah.');
    }

    public function destroy($id): RedirectResponse
    {
        $promotor = Promotor::findOrFail($id);

        if (! app(AdminCatalogService::class)->delete($promotor)) {
            return redirect()->route('promotor.index')
                ->with('error', 'Promotor masih punya konser, tidak bisa dihapus.');
        }


        return redirect()->route('promotor.index')
            ->with('success', 'Promotor berhasil dihapus.');
    }
}