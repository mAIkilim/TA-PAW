@extends('layouts.main')
@section('title', 'Log Aktivitas')
@section('content')
<div class="page-heading">
    <div><div class="page-eyebrow">Administrator History</div><h1>Log Aktivitas</h1>
        <p>Riwayat perubahan administrator, terbaru lebih dahulu. Waktu dan filter tanggal menggunakan WIB (Asia/Jakarta). Riwayat hanya dapat dibaca.</p></div>
    <span class="badge bg-primary">{{ number_format($logs->total(), 0, ',', '.') }} aktivitas</span>
</div>
@if ($errors->any())
<div class="alert alert-danger" role="alert"><strong>Periksa filter aktivitas.</strong><ul class="mb-0">
    @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
</ul></div>
@endif
<div class="card mb-4"><div class="card-header">Filter Aktivitas</div><div class="card-body">
    <form action="{{ route('activity-logs.index') }}" method="GET" class="admin-filter-grid activity-filter-grid">
        <div class="col-sm-6 col-xl-2"><label for="activity-start" class="form-label">Dari tanggal</label>
            <input id="activity-start" type="date" name="dari" class="form-control" value="{{ $filters['dari'] ?? '' }}"></div>
        <div class="col-sm-6 col-xl-2"><label for="activity-end" class="form-label">Sampai tanggal</label>
            <input id="activity-end" type="date" name="sampai" class="form-control" value="{{ $filters['sampai'] ?? '' }}"></div>
        <div class="col-sm-6 col-xl-3"><label for="activity-type" class="form-label">Jenis aktivitas</label>
            <select id="activity-type" name="action" class="form-select"><option value="">Semua aktivitas</option>
                @foreach ($labels as $key => $label)<option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>@endforeach
            </select></div>
        <div class="col-sm-6 col-xl-3"><label for="activity-search" class="form-label">Cari deskripsi atau ID data</label>
            <input id="activity-search" type="search" name="q" maxlength="100" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="Nama konser atau ID internal"></div>
        <div class="col-xl-2 filter-actions"><button class="btn btn-primary" type="submit">Terapkan</button>
            <a href="{{ route('activity-logs.index') }}" class="btn btn-outline-secondary">Reset</a></div>
    </form>
</div></div>
<div class="card"><div class="card-header">Riwayat Administrator</div><div class="table-responsive border-0 rounded-0" tabindex="0" role="region" aria-label="Tabel riwayat aktivitas administrator. Geser horizontal untuk melihat seluruh kolom.">
    <table class="table table-hover align-middle activity-table">
        <caption class="visually-hidden">Tabel riwayat aktivitas administrator. Geser horizontal untuk melihat seluruh kolom.</caption><thead><tr><th scope="col">Waktu</th><th scope="col">Administrator</th><th scope="col">Aktivitas</th><th scope="col">Data Terkait</th><th scope="col">Deskripsi</th></tr></thead><tbody>
    @forelse ($logs as $log)
        @php($badge = str_ends_with($log->action, '.deleted') || $log->action === 'order.cancelled' ? 'danger' : (str_ends_with($log->action, '.updated') ? 'warning' : 'success'))
        <tr><td class="text-nowrap"><time datetime="{{ $log->created_at->setTimezone('Asia/Jakarta')->toIso8601String() }}">{{ $log->created_at->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB</time></td>
            <td>{{ $log->actor_name }}<small class="d-block text-muted">{{ $log->user_id ? 'Admin #'.$log->user_id : 'Akun sudah dihapus' }}</small></td>
            <td><span class="badge bg-{{ $badge }}">{{ $labels[$log->action] ?? $log->action }}</span></td>
            <td>{{ $log->subject_type }} #{{ $log->subject_id }}</td><td>{{ $log->description }}</td></tr>
    @empty
        <tr><td colspan="5"><div class="table-empty"><i class="bi bi-clock-history"></i><h3>Belum ada aktivitas</h3>
            <p>Tidak ada aktivitas yang sesuai dengan filter. Riwayat dimulai sejak fitur ini diaktifkan.</p></div></td></tr>
    @endforelse
    </tbody></table>
</div></div>
@if ($logs->hasPages())
<nav class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4" aria-label="Halaman log aktivitas">
    <span>Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</span><div class="d-flex gap-2">
    @if ($logs->previousPageUrl())<a class="btn btn-outline-secondary" rel="prev" href="{{ $logs->previousPageUrl() }}">Sebelumnya</a>@endif
    @if ($logs->nextPageUrl())<a class="btn btn-outline-secondary" rel="next" href="{{ $logs->nextPageUrl() }}">Berikutnya</a>@endif
    </div>
</nav>
@endif
@endsection
