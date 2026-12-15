
@if ($status === 'lunas')

    <span class="badge bg-success">
        <i class="bi bi-check-circle me-1"></i>
        Lunas
    </span>

@elseif ($status === 'menunggu_bayar')

    <span class="badge bg-warning text-dark">
        <i class="bi bi-clock me-1"></i>
        Menunggu bayar
    </span>

@elseif ($status === 'batal')

    <span class="badge bg-danger">
        <i class="bi bi-x-circle me-1"></i>
        Dibatalkan
    </span>

@else

    <span class="badge bg-secondary">
        {{ $status }}
    </span>

@endif
