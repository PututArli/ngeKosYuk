@foreach(['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $flashKey => $alertType)
    @if(session($flashKey))
        <div class="alert alert-{{ $alertType }} py-2 px-3 small mb-4 d-flex justify-content-between align-items-center gap-2" role="alert">
            <span>{{ session($flashKey) }}</span>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
        </div>
    @endif
@endforeach
