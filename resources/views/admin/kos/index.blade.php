@extends('layouts.app')

@section('title', 'Monitoring Properti & Kamar - Admin')

@section('content')
@include('admin.partials.navbar')

@php
    $activeStatus = request('status');
    $activeTipe = request('tipe_kos');
    $activeSearch = request('q');
    $hasFilter = filled($activeStatus) || filled($activeTipe) || filled($activeSearch);

    $failedBlacklistKosId = session('blacklist_kos_id');
    $failedBlacklistKos = $failedBlacklistKosId
        ? $daftarKos->getCollection()->firstWhere('id', (int) $failedBlacklistKosId)
        : null;
@endphp

<div class="container py-4">
    <div class="nk-page-header">
        <div>
            <h1 class="nk-page-title">Monitoring Properti &amp; Kamar Kos</h1>
            <p class="nk-page-subtitle">Pantau seluruh properti kos mitra, ketersediaan kamar, serta moderasi status blacklist properti.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn-nk-secondary">
                Kelola Pengguna
            </a>
            <a href="{{ route('admin.transaksi.index') }}" class="btn-nk-primary">
                Audit Transaksi
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 px-3 small mb-4 d-flex justify-content-between align-items-center gap-2" role="alert">
            <span>{{ session('success') }}</span>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info py-2 px-3 small mb-4 d-flex justify-content-between align-items-center gap-2" role="alert">
            <span>{{ session('info') }}</span>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger py-2 px-3 small mb-4 d-flex justify-content-between align-items-center gap-2" role="alert">
            <span>{{ session('error') }}</span>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
        </div>
    @endif

    @if($errors->blacklist->any())
        <div class="alert alert-danger py-2 px-3 small mb-4" role="alert">
            <strong class="d-block mb-1">Blacklist belum dapat diproses:</strong>
            <ul class="mb-0 ps-3">
                @foreach($errors->blacklist->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="nk-metric-strip mb-4">
        <div class="nk-metric-cell">
            <span class="nk-metric-label">Total Properti Kos</span>
            <div class="nk-metric-value">{{ $totalKos }}</div>
            <div class="nk-metric-sub"><span class="font-mono">{{ $totalKosAktif }}</span> aktif tampil di katalog</div>
        </div>
        <div class="nk-metric-cell">
            <span class="nk-metric-label">Properti Diblacklist</span>
            <div class="nk-metric-value" style="color: {{ $totalBlacklisted > 0 ? 'var(--nk-rose-ink)' : 'var(--nk-ink)' }};">
                {{ $totalBlacklisted }}
            </div>
            <div class="nk-metric-sub">
                @if($totalBlacklisted > 0)
                    <a href="{{ route('admin.kos.index', ['status' => 'blacklist']) }}" class="text-decoration-none fw-semibold" style="color: var(--nk-rose-ink);">
                        Lihat daftar blacklist
                    </a>
                @else
                    Semua properti berstatus aktif
                @endif
            </div>
        </div>
        <div class="nk-metric-cell">
            <span class="nk-metric-label">Total Unit Kamar</span>
            <div class="nk-metric-value">{{ $totalKamar }}</div>
            <div class="nk-metric-sub"><span class="font-mono">{{ $totalTersedia }}</span> kosong &middot; <span class="font-mono">{{ $totalTerisi }}</span> terisi</div>
        </div>
        <div class="nk-metric-cell">
            <span class="nk-metric-label">Kamar Tersedia</span>
            <div class="nk-metric-value" style="color: var(--nk-teal);">{{ $totalTersedia }}</div>
            <div class="nk-metric-sub">Dari seluruh unit terdaftar</div>
        </div>
    </div>

    <div class="nk-card p-3 mb-4">
        <div class="d-flex flex-column gap-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="nk-tabs" role="group" aria-label="Filter status moderasi properti">
                        <a href="{{ route('admin.kos.index', array_filter(['tipe_kos' => $activeTipe, 'q' => $activeSearch])) }}"
                           class="nk-tab {{ ! $activeStatus ? 'active' : '' }}">
                            Semua ({{ $totalKos }})
                        </a>
                        <a href="{{ route('admin.kos.index', array_filter(['status' => 'aktif', 'tipe_kos' => $activeTipe, 'q' => $activeSearch])) }}"
                           class="nk-tab {{ $activeStatus === 'aktif' ? 'active' : '' }}">
                            Aktif ({{ $totalKosAktif }})
                        </a>
                        <a href="{{ route('admin.kos.index', array_filter(['status' => 'blacklist', 'tipe_kos' => $activeTipe, 'q' => $activeSearch])) }}"
                           class="nk-tab {{ $activeStatus === 'blacklist' ? 'active' : '' }}">
                            Diblacklist ({{ $totalBlacklisted }})
                        </a>
                    </div>

                    <div class="nk-tabs" role="group" aria-label="Filter tipe penghuni kos">
                        <a href="{{ route('admin.kos.index', array_filter(['status' => $activeStatus, 'q' => $activeSearch])) }}"
                           class="nk-tab {{ ! $activeTipe ? 'active' : '' }}">
                            Semua Tipe
                        </a>
                        <a href="{{ route('admin.kos.index', array_filter(['status' => $activeStatus, 'tipe_kos' => 'putra', 'q' => $activeSearch])) }}"
                           class="nk-tab {{ $activeTipe === 'putra' ? 'active' : '' }}">
                            Putra
                        </a>
                        <a href="{{ route('admin.kos.index', array_filter(['status' => $activeStatus, 'tipe_kos' => 'putri', 'q' => $activeSearch])) }}"
                           class="nk-tab {{ $activeTipe === 'putri' ? 'active' : '' }}">
                            Putri
                        </a>
                        <a href="{{ route('admin.kos.index', array_filter(['status' => $activeStatus, 'tipe_kos' => 'campur', 'q' => $activeSearch])) }}"
                           class="nk-tab {{ $activeTipe === 'campur' ? 'active' : '' }}">
                            Campur
                        </a>
                    </div>
                </div>

                <form action="{{ route('admin.kos.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                    @if($activeStatus)
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    @if($activeTipe)
                        <input type="hidden" name="tipe_kos" value="{{ $activeTipe }}">
                    @endif
                    <label for="admin-kos-search" class="visually-hidden">Cari properti kos</label>
                    <input type="text"
                           id="admin-kos-search"
                           name="q"
                           class="form-control form-control-sm"
                           style="min-width: 220px;"
                           placeholder="Cari kos, alamat, pemilik, alasan..."
                           value="{{ $activeSearch }}">
                    <button type="submit" class="btn-nk-primary py-1 px-3 small">Cari</button>
                    @if($hasFilter)
                        <a href="{{ route('admin.kos.index') }}" class="btn-nk-secondary py-1 px-3 small">Reset</a>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="nk-card overflow-hidden">
        @if($daftarKos->count() > 0)
            <div class="table-responsive">
                <table class="nk-table">
                    <thead>
                        <tr>
                            <th>Nama Properti &amp; Status</th>
                            <th>Mitra Pemilik</th>
                            <th>Tipe</th>
                            <th>Okupansi Kamar</th>
                            <th>Rentang Tarif / Bulan</th>
                            <th class="text-end">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarKos as $kos)
                            @php
                                $tersediaCount = $kos->kamars->where('status', 'tersedia')->count();
                                $terisiCount = $kos->kamars->where('status', 'terisi')->count();
                                $minHarga = $kos->kamars->min('harga_per_bulan');
                                $maxHarga = $kos->kamars->max('harga_per_bulan');
                                $blacklistedAtLabel = $kos->blacklisted_at
                                    ? $kos->blacklisted_at->format('d M Y, H:i')
                                    : null;
                                $blacklistedByName = $kos->blacklistedBy->name ?? 'Admin';
                            @endphp
                            <tr class="{{ $kos->is_blacklisted ? 'nk-row-blacklisted' : '' }}">
                                <td style="min-width: 240px;">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-semibold">{{ $kos->nama_kos }}</span>
                                        @if($kos->is_blacklisted)
                                            <span class="nk-badge nk-badge-danger">
                                                <i class="bi bi-slash-circle" aria-hidden="true"></i>
                                                Diblacklist
                                            </span>
                                        @else
                                            <span class="nk-badge nk-badge-success">Aktif</span>
                                        @endif
                                    </div>
                                    <div class="small text-secondary">{{ $kos->alamat }}</div>

                                    @if($kos->is_blacklisted)
                                        <div class="mt-2 small" style="color: var(--nk-rose-ink);">
                                            <span class="fw-semibold">Alasan:</span>
                                            {{ \Illuminate\Support\Str::limit($kos->alasan_blacklist ?: 'Tidak ada catatan alasan.', 110) }}
                                        </div>
                                        @if($blacklistedAtLabel)
                                            <div class="small text-secondary font-mono" style="font-size: 0.74rem;">
                                                {{ $blacklistedAtLabel }} oleh {{ $blacklistedByName }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $kos->pemilik->name ?? '-' }}</div>
                                    <div class="small text-secondary font-mono">{{ $kos->pemilik->nomor_hp ?? $kos->pemilik->email ?? '-' }}</div>
                                </td>
                                <td>
                                    @if($kos->tipe_kos === 'putra')
                                        <span class="nk-badge nk-badge-info">Putra</span>
                                    @elseif($kos->tipe_kos === 'putri')
                                        <span class="nk-badge nk-badge-teal">Putri</span>
                                    @else
                                        <span class="nk-badge nk-badge-neutral">Campur</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-mono small">
                                        <strong>{{ $kos->kamars_count }}</strong> unit total
                                    </div>
                                    <div class="small text-secondary">
                                        <span class="font-mono">{{ $tersediaCount }}</span> kosong &middot; <span class="font-mono">{{ $terisiCount }}</span> terisi
                                    </div>
                                    @if($kos->sewa_pending_count > 0 || $kos->sewa_aktif_count > 0)
                                        <div class="small text-secondary" style="font-size: 0.74rem;">
                                            @if($kos->sewa_aktif_count > 0)
                                                <span class="font-mono">{{ $kos->sewa_aktif_count }}</span> sewa aktif
                                            @endif
                                            @if($kos->sewa_aktif_count > 0 && $kos->sewa_pending_count > 0)
                                                &middot;
                                            @endif
                                            @if($kos->sewa_pending_count > 0)
                                                <span class="font-mono">{{ $kos->sewa_pending_count }}</span> menunggu
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="font-mono small">
                                    @if($minHarga)
                                        Rp {{ number_format($minHarga, 0, ',', '.') }}
                                        @if($maxHarga && $maxHarga != $minHarga)
                                            s/d Rp {{ number_format($maxHarga, 0, ',', '.') }}
                                        @endif
                                    @else
                                        <span class="text-secondary">Belum ada kamar</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <button type="button"
                                                class="btn-nk-secondary py-1 px-2 small"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalDetailKos{{ $kos->id }}">
                                            Rincian Kamar
                                        </button>

                                        @if($kos->is_blacklisted)
                                            <button type="button"
                                                    class="btn-nk-teal py-1 px-2 small js-open-restore-modal"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalPulihkanKos"
                                                    data-action="{{ route('admin.kos.pulihkan', $kos->id) }}"
                                                    data-kos-name="{{ $kos->nama_kos }}"
                                                    data-owner-name="{{ $kos->pemilik->name ?? '-' }}"
                                                    data-reason="{{ $kos->alasan_blacklist ?: 'Tidak ada catatan alasan.' }}"
                                                    data-blacklisted-at="{{ $blacklistedAtLabel ?? 'Tidak tercatat' }}"
                                                    data-blacklisted-by="{{ $blacklistedByName }}">
                                                Pulihkan
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="btn-nk-danger-outline py-1 px-2 small js-open-blacklist-modal"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalBlacklistKos"
                                                    data-kos-id="{{ $kos->id }}"
                                                    data-action="{{ route('admin.kos.blacklist', $kos->id) }}"
                                                    data-kos-name="{{ $kos->nama_kos }}"
                                                    data-owner-name="{{ $kos->pemilik->name ?? '-' }}"
                                                    data-active-sewa="{{ $kos->sewa_aktif_count }}"
                                                    data-pending-sewa="{{ $kos->sewa_pending_count }}">
                                                Blacklist
                                            </button>
                                        @endif

                                        <form action="{{ route('admin.kos.destroy', $kos->id) }}"
                                              method="POST"
                                              class="js-confirm-delete"
                                              data-confirm-message="Hapus properti {{ $kos->nama_kos }} beserta seluruh unit kamarnya?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-nk-secondary py-1 px-2 small" style="color: var(--nk-rose-ink);">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>

                            @push('modals')
                            <div class="modal fade" id="modalDetailKos{{ $kos->id }}" tabindex="-1" aria-labelledby="modalDetailKosLabel{{ $kos->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <div>
                                                <h2 class="modal-title h6 fw-bold mb-0" id="modalDetailKosLabel{{ $kos->id }}">
                                                    {{ $kos->nama_kos }}
                                                    @if($kos->is_blacklisted)
                                                        <span class="nk-badge nk-badge-danger ms-2">Diblacklist</span>
                                                    @endif
                                                </h2>
                                                <span class="small text-secondary">Pemilik: {{ $kos->pemilik->name ?? '-' }} &middot; {{ $kos->alamat }}</span>
                                            </div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body p-0">
                                            @if($kos->is_blacklisted)
                                                <div class="p-3 border-bottom">
                                                    <div class="nk-blacklist-panel small">
                                                        <strong class="d-block mb-1">Status Moderasi: Diblacklist</strong>
                                                        <div>{{ $kos->alasan_blacklist ?: 'Tidak ada catatan alasan.' }}</div>
                                                        @if($blacklistedAtLabel)
                                                            <div class="mt-1 font-mono" style="font-size: 0.75rem;">
                                                                Dicatat pada {{ $blacklistedAtLabel }} oleh {{ $blacklistedByName }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            @if($kos->kamars->count() > 0)
                                                <div class="table-responsive">
                                                    <table class="nk-table">
                                                        <thead>
                                                            <tr>
                                                                <th>No. Kamar</th>
                                                                <th>Fasilitas</th>
                                                                <th>Tarif / Bulan</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($kos->kamars as $km)
                                                                <tr>
                                                                    <td class="font-mono fw-semibold">Kamar {{ $km->nomor_kamar }}</td>
                                                                    <td class="small text-secondary">{{ $km->fasilitas ?: '-' }}</td>
                                                                    <td class="font-mono">Rp {{ number_format($km->harga_per_bulan, 0, ',', '.') }}</td>
                                                                    <td>
                                                                        @if($km->status === 'tersedia')
                                                                            <span class="nk-badge nk-badge-success">Tersedia</span>
                                                                        @else
                                                                            <span class="nk-badge nk-badge-danger">Terisi</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <div class="p-4 text-center text-secondary small">
                                                    Properti kos ini belum memiliki unit kamar terdaftar.
                                                </div>
                                            @endif
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn-nk-secondary" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endpush
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($daftarKos->hasPages())
                <div class="p-3 border-top">
                    {{ $daftarKos->links() }}
                </div>
            @endif
        @else
            <div class="p-5 text-center">
                @if($activeStatus === 'blacklist' && ! $activeTipe && ! $activeSearch)
                    <h2 class="h6 fw-bold mb-1">Tidak Ada Properti yang Diblacklist</h2>
                    <p class="text-secondary small mb-3">Seluruh properti kos mitra saat ini dalam kondisi aktif dan tampil di katalog.</p>
                    <a href="{{ route('admin.kos.index') }}" class="btn-nk-secondary small">Lihat Semua Properti</a>
                @elseif($hasFilter)
                    <h2 class="h6 fw-bold mb-1">Tidak Ada Properti yang Sesuai Filter</h2>
                    <p class="text-secondary small mb-3">Ubah kata kunci pencarian atau hapus filter aktif untuk menampilkan kembali daftar properti.</p>
                    <a href="{{ route('admin.kos.index') }}" class="btn-nk-secondary small">Reset Filter</a>
                @else
                    <h2 class="h6 fw-bold mb-1">Belum Ada Properti Kos Terdaftar</h2>
                    <p class="text-secondary small mb-0">Properti kos yang didaftarkan oleh mitra pemilik akan tampil otomatis di halaman ini.</p>
                @endif
            </div>
        @endif
    </div>
</div>

@push('modals')
    {{-- Modal Konfirmasi Blacklist Kos --}}
    <div class="modal fade" id="modalBlacklistKos" tabindex="-1" aria-labelledby="modalBlacklistKosLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formBlacklistKos"
                  action="{{ $failedBlacklistKos ? route('admin.kos.blacklist', $failedBlacklistKos->id) : '' }}"
                  method="POST"
                  class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title h6 fw-bold mb-0" id="modalBlacklistKosLabel">Blacklist Properti Kos</h2>
                        <span class="small text-secondary" id="blacklistTargetMeta">
                            {{ $failedBlacklistKos ? $failedBlacklistKos->nama_kos . ' (Pemilik: ' . ($failedBlacklistKos->pemilik->name ?? '-') . ')' : '' }}
                        </span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="nk-blacklist-panel small mb-3">
                        <strong class="d-block mb-1">Dampak penonaktifan blacklist:</strong>
                        <ul class="mb-0 ps-3">
                            <li>Properti langsung disembunyikan dari halaman utama, pencarian, dan detail kos publik.</li>
                            <li>Calon penyewa tidak dapat mengajukan sewa baru dan pemilik tidak dapat menyetujui pengajuan menunggu.</li>
                            <li>Kontrak sewa yang sudah aktif tetap dapat diakses penyewa untuk pembayaran dan kwitansi.</li>
                        </ul>
                    </div>

                    <div id="blacklistActiveWarning" class="alert alert-warning py-2 px-3 small mb-3 {{ ($failedBlacklistKos && ($failedBlacklistKos->sewa_aktif_count > 0 || $failedBlacklistKos->sewa_pending_count > 0)) ? '' : 'd-none' }}" role="status">
                        <span id="blacklistActiveWarningText">
                            @if($failedBlacklistKos && ($failedBlacklistKos->sewa_aktif_count > 0 || $failedBlacklistKos->sewa_pending_count > 0))
                                Properti ini memiliki {{ $failedBlacklistKos->sewa_aktif_count }} kontrak aktif dan {{ $failedBlacklistKos->sewa_pending_count }} pengajuan menunggu.
                            @endif
                        </span>
                    </div>

                    <div class="mb-3">
                        <label for="alasan_blacklist_input" class="form-label">
                            Alasan Blacklist <span style="color: var(--nk-rose-ink);">*</span>
                        </label>
                        <textarea id="alasan_blacklist_input"
                                  name="alasan_blacklist"
                                  rows="3"
                                  minlength="5"
                                  maxlength="1000"
                                  class="form-control @if($errors->blacklist->has('alasan_blacklist')) is-invalid @endif"
                                  placeholder="Jelaskan pelanggaran atau alasan penonaktifan agar pemilik kos dapat melakukan perbaikan."
                                  required>{{ old('alasan_blacklist') }}</textarea>
                        @if($errors->blacklist->has('alasan_blacklist'))
                            <div class="invalid-feedback d-block">
                                {{ $errors->blacklist->first('alasan_blacklist') }}
                            </div>
                        @endif
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <span class="form-text m-0">Minimal 5 karakter. Alasan ini akan ditampilkan ke pemilik kos.</span>
                            <span class="small font-mono text-secondary" id="alasanCharCount">0/1000</span>
                        </div>

                        <div class="d-flex flex-wrap gap-1 mt-2" aria-label="Pilihan cepat alasan blacklist">
                            @foreach([
                                'Foto atau deskripsi fasilitas tidak sesuai kondisi asli.',
                                'Laporan keluhan serius dari penghuni terkait keamanan/kebersihan.',
                                'Indikasi praktik penipuan atau tarif tidak transparan.',
                                'Melanggar syarat dan ketentuan operasional mitra ngeKosYuk.',
                            ] as $preset)
                                <button type="button" class="nk-reason-chip js-reason-preset" data-reason="{{ $preset }}">
                                    + {{ \Illuminate\Support\Str::limit($preset, 36) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div id="blacklistPendingOption" class="form-check mb-0 {{ ($failedBlacklistKos && $failedBlacklistKos->sewa_pending_count > 0) ? '' : 'd-none' }}">
                        <input class="form-check-input"
                               type="checkbox"
                               value="1"
                               id="tolak_sewa_pending_input"
                               name="tolak_sewa_pending"
                               @checked(old('tolak_sewa_pending', true))>
                        <label class="form-check-label small" for="tolak_sewa_pending_input" id="blacklistPendingLabel">
                            Tolak otomatis semua pengajuan sewa yang masih menunggu pada properti ini.
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-nk-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-nk-danger" id="btnSubmitBlacklist">
                        Konfirmasi Blacklist
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Pulihkan Kos --}}
    <div class="modal fade" id="modalPulihkanKos" tabindex="-1" aria-labelledby="modalPulihkanKosLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="formPulihkanKos" action="" method="POST" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title h6 fw-bold mb-0" id="modalPulihkanKosLabel">Cabut Blacklist Properti</h2>
                        <span class="small text-secondary" id="restoreTargetMeta"></span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="nk-blacklist-panel small mb-3">
                        <strong class="d-block mb-1">Catatan Blacklist Saat Ini</strong>
                        <p class="mb-1" id="restoreReasonText"></p>
                        <span class="font-mono" style="font-size: 0.75rem;" id="restoreAuditMeta"></span>
                    </div>
                    <p class="small text-secondary mb-0">
                        Setelah dipulihkan, properti kos akan langsung tampil kembali pada halaman utama, hasil pencarian, dan dapat menerima pengajuan sewa baru.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-nk-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-nk-teal" id="btnSubmitRestore">
                        Pulihkan Properti
                    </button>
                </div>
            </form>
        </div>
    </div>
@endpush
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var blacklistForm = document.getElementById('formBlacklistKos');
    var blacklistMeta = document.getElementById('blacklistTargetMeta');
    var alasanInput = document.getElementById('alasan_blacklist_input');
    var alasanCount = document.getElementById('alasanCharCount');
    var activeWarning = document.getElementById('blacklistActiveWarning');
    var activeWarningText = document.getElementById('blacklistActiveWarningText');
    var pendingOption = document.getElementById('blacklistPendingOption');
    var pendingCheckbox = document.getElementById('tolak_sewa_pending_input');
    var pendingLabel = document.getElementById('blacklistPendingLabel');
    var submitBlacklistBtn = document.getElementById('btnSubmitBlacklist');

    var restoreForm = document.getElementById('formPulihkanKos');
    var restoreMeta = document.getElementById('restoreTargetMeta');
    var restoreReasonText = document.getElementById('restoreReasonText');
    var restoreAuditMeta = document.getElementById('restoreAuditMeta');
    var submitRestoreBtn = document.getElementById('btnSubmitRestore');

    function updateCharCount() {
        if (!alasanInput || !alasanCount) return;
        alasanCount.textContent = alasanInput.value.length + '/1000';
    }

    if (alasanInput) {
        updateCharCount();
        alasanInput.addEventListener('input', updateCharCount);
    }

    document.querySelectorAll('.js-open-blacklist-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var action = btn.getAttribute('data-action') || '';
            var kosName = btn.getAttribute('data-kos-name') || '';
            var ownerName = btn.getAttribute('data-owner-name') || '-';
            var activeSewa = parseInt(btn.getAttribute('data-active-sewa') || '0', 10);
            var pendingSewa = parseInt(btn.getAttribute('data-pending-sewa') || '0', 10);

            blacklistForm.setAttribute('action', action);
            blacklistMeta.textContent = kosName + ' (Pemilik: ' + ownerName + ')';

            if (alasanInput) {
                alasanInput.value = '';
                alasanInput.classList.remove('is-invalid');
                updateCharCount();
            }

            if (activeSewa > 0 || pendingSewa > 0) {
                var parts = [];
                if (activeSewa > 0) parts.push(activeSewa + ' kontrak sewa aktif');
                if (pendingSewa > 0) parts.push(pendingSewa + ' pengajuan menunggu');
                activeWarningText.textContent = 'Properti ini memiliki ' + parts.join(' dan ') + '.';
                activeWarning.classList.remove('d-none');
            } else {
                activeWarning.classList.add('d-none');
            }

            if (pendingSewa > 0) {
                pendingOption.classList.remove('d-none');
                pendingCheckbox.checked = true;
                pendingLabel.textContent = 'Tolak otomatis ' + pendingSewa + ' pengajuan sewa yang masih menunggu pada properti ini.';
            } else {
                pendingOption.classList.add('d-none');
                pendingCheckbox.checked = false;
            }

            if (submitBlacklistBtn) {
                submitBlacklistBtn.disabled = false;
                submitBlacklistBtn.textContent = 'Konfirmasi Blacklist';
            }
        });
    });

    document.querySelectorAll('.js-reason-preset').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!alasanInput) return;
            var preset = btn.getAttribute('data-reason') || '';
            alasanInput.value = preset;
            alasanInput.classList.remove('is-invalid');
            updateCharCount();
            alasanInput.focus();
        });
    });

    if (blacklistForm) {
        blacklistForm.addEventListener('submit', function () {
            if (submitBlacklistBtn) {
                submitBlacklistBtn.disabled = true;
                submitBlacklistBtn.textContent = 'Memproses...';
            }
        });
    }

    document.querySelectorAll('.js-open-restore-modal').forEach(function (btn) {
        btn.addEventListener('click', function () {
            restoreForm.setAttribute('action', btn.getAttribute('data-action') || '');
            restoreMeta.textContent = (btn.getAttribute('data-kos-name') || '') + ' (Pemilik: ' + (btn.getAttribute('data-owner-name') || '-') + ')';
            restoreReasonText.textContent = btn.getAttribute('data-reason') || 'Tidak ada catatan alasan.';
            restoreAuditMeta.textContent = 'Dicatat pada ' + (btn.getAttribute('data-blacklisted-at') || '-') + ' oleh ' + (btn.getAttribute('data-blacklisted-by') || 'Admin');

            if (submitRestoreBtn) {
                submitRestoreBtn.disabled = false;
                submitRestoreBtn.textContent = 'Pulihkan Properti';
            }
        });
    });

    if (restoreForm) {
        restoreForm.addEventListener('submit', function () {
            if (submitRestoreBtn) {
                submitRestoreBtn.disabled = true;
                submitRestoreBtn.textContent = 'Memproses...';
            }
        });
    }

    document.querySelectorAll('.js-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm-message') || 'Hapus properti ini?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    @if($errors->blacklist->any() && $failedBlacklistKos)
        var blacklistModalEl = document.getElementById('modalBlacklistKos');
        if (blacklistModalEl && window.bootstrap) {
            var modal = new window.bootstrap.Modal(blacklistModalEl);
            modal.show();
        }
    @endif
});
</script>
@endpush
