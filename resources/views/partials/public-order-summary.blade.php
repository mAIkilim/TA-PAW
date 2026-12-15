<div class="mb-3">
    <span class="text-muted small">Kode pesanan</span>
    <div class="order-reference fs-4 d-block mt-2">{{ $order->kode_pesanan }}</div>
</div>
<h2 class="h4">{{ $order->konser->nama }}</h2>
<dl class="row mb-0">
    <dt class="col-6 text-muted">Kategori</dt><dd class="col-6 text-end">{{ $order->ticketType?->nama ?? '-' }}</dd>
    <dt class="col-6 text-muted">Jumlah</dt><dd class="col-6 text-end">{{ $order->jumlah }} tiket</dd>
    <dt class="col-6 text-muted">Total</dt><dd class="col-6 text-end">Rp{{ number_format($order->total, 0, ',', '.') }}</dd>
    <dt class="col-6 text-muted">Status</dt><dd class="col-6 text-end">@include('partials.badge-status', ['status' => $order->status])</dd>
</dl>
