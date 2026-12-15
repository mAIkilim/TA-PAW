<?php

namespace App\Http\Controllers;

use App\Models\Konser;
use App\Models\TicketType;
use App\Services\TicketInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketTypeController extends Controller
{
    public function __construct(private TicketInventoryService $inventory) {}

    public function index(Konser $konser): View
    {
        return view('jenis-tiket', ['konser' => $konser->load('ticketTypes')]);
    }

    public function store(Request $request, Konser $konser): RedirectResponse
    {
        $data = $request->validate($this->aturan());
        $this->inventory->create($konser, $data);

        return back()->with('success', 'Jenis tiket berhasil ditambahkan.');
    }

    public function update(Request $request, TicketType $ticketType): RedirectResponse
    {
        $request->merge(['editing_ticket_type_id' => (string) $ticketType->id]);
        $data = $request->validate($this->aturan());
        $this->inventory->update($ticketType, $data);

        return back()->with('success', 'Jenis tiket berhasil diubah.');
    }

    public function destroy(TicketType $ticketType): RedirectResponse
    {
        if (! $this->inventory->delete($ticketType)) {
            return back()->with('error', 'Jenis tiket tidak dapat dihapus karena sudah dipakai pesanan.');
        }

        return back()->with('success', 'Jenis tiket berhasil dihapus.');
    }

    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'min:0'],
            'sisa' => ['required', 'integer', 'min:0'],
        ];
    }
}
