@extends('layouts.app')

@section('title', 'Kelola Kos - ngeKosYuk')

@section('content')
@include('pemilik.partials.navbar')

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Kelola Kos</h2>
            <p class="text-muted mb-0">Atur informasi dan daftar properti kos Anda.</p>
        </div>
        <a href="{{ route('pemilik.kelola-kos.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Tambah Kos
        </a>
    </div>

    @foreach (['success' => 'success', 'error' => 'danger'] as $key => $type)
        @if (session($key))
            <div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert">
                {{ session($key) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    @endforeach

    @if ($kos->isEmpty())
        <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-buildings display-4 text-muted mb-3"></i>
            <h5 class="fw-bold">Belum ada kos terdaftar</h5>
            <p class="text-muted">Tambahkan kos untuk mulai mengelola kamar dan penyewaan.</p>
            <a href="{{ route('pemilik.kelola-kos.create') }}" class="btn btn-primary align-self-center">Tambah Kos</a>
        </div>
    @else
        <div class="row g-3">
            @foreach ($kos as $item)
                <div class="col-md-6 col-xl-4">
                    <article class="nk-card h-100 overflow-hidden d-flex flex-column" style="{{ $item->is_blacklisted ? 'border-color: var(--nk-rose-border);' : '' }}">
                        @if ($item->foto)
                            <img src="{{ str_starts_with($item->foto, 'http') ? $item->foto : asset('storage/' . $item->foto) }}" class="card-img-top" alt="Foto {{ $item->nama_kos }}" width="400" height="190" style="height: 190px; object-fit: cover;">
                        @else
                            <div class="bg-light d-flex align-items-center justify-content-center text-secondary" style="height: 190px;">
                                <i class="bi bi-building display-4" aria-hidden="true"></i>
                            </div>
                        @endif
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h2 class="h6 fw-bold mb-0">{{ $item->nama_kos }}</h2>
                                <div class="d-flex flex-wrap gap-1 justify-content-end">
                                    @if ($item->is_blacklisted)
                                        <span class="nk-badge nk-badge-danger">Diblacklist</span>
                                    @endif
                                    <span class="nk-badge nk-badge-info">{{ ucfirst($item->tipe_kos) }}</span>
                                </div>
                            </div>
                            @if ($item->is_blacklisted)
                                <div class="nk-blacklist-panel small mb-3" role="status">
                                    <strong class="d-block mb-1">Properti Diblacklist Admin</strong>
                                    <div class="mb-1">
                                        {{ $item->alasan_blacklist ?: 'Properti ini dinonaktifkan sementara oleh admin.' }}
                                    </div>
                                    @if ($item->blacklisted_at)
                                        <div class="font-mono" style="font-size: 0.74rem;">
                                            Sejak {{ $item->blacklisted_at->format('d M Y, H:i') }}
                                        </div>
                                    @endif
                                    <div class="mt-1" style="font-size: 0.76rem;">
                                        Disembunyikan dari katalog publik dan tidak dapat menerima persetujuan sewa baru hingga dipulihkan admin.
                                    </div>
                                </div>
                            @endif
                            <p class="text-secondary small mb-2"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $item->alamat }}</p>
                            <p class="small text-secondary">{{ $item->deskripsi ?: 'Belum ada deskripsi.' }}</p>
                            <div class="d-flex gap-3 small text-secondary mt-auto mb-3 pt-2 border-top">
                                <span><i class="bi bi-door-open me-1" aria-hidden="true"></i>{{ $item->kamars_count }} kamar</span>
                                <span><i class="bi bi-star-fill text-warning me-1" aria-hidden="true"></i>{{ $item->ulasans_avg_rating ? number_format($item->ulasans_avg_rating, 1) : 'Belum ada rating' }}</span>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('pemilik.kelola-kos.edit', $item) }}" class="btn-nk-secondary py-1 px-3 small flex-fill">
                                    <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                </a>
                                <form action="{{ route('pemilik.kelola-kos.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus kos ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-nk-danger-outline py-1 px-3 small" aria-label="Hapus {{ $item->nama_kos }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $kos->links() }}</div>
    @endif
</div>
@endsection
