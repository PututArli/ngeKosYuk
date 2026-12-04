@extends('layouts.app')

@section('title', 'Voucher Diskon - Admin')

@section('content')
@include('admin.partials.navbar')

<div class="container py-4" style="max-width: 900px;">
    <h1 class="h4 fw-bold mb-3">Voucher Diskon</h1>

    @if(session('success'))
        <div class="alert alert-success py-2 px-3 small mb-3">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger py-2 px-3 small mb-3">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 px-3 small mb-3">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('admin.vouchers.store') }}" method="POST" class="nk-card p-3 mb-4">
        @csrf
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="kode" class="form-label small mb-1">Kode</label>
                <input type="text" id="kode" name="kode" class="form-control form-control-sm font-mono text-uppercase"
                       placeholder="HEMAT10" value="{{ old('kode') }}" maxlength="30" required>
            </div>
            <div class="col-md-3">
                <label for="tipe_diskon" class="form-label small mb-1">Tipe</label>
                <select id="tipe_diskon" name="tipe_diskon" class="form-select form-select-sm" required>
                    <option value="persen" {{ old('tipe_diskon', 'persen') === 'persen' ? 'selected' : '' }}>Persen (%)</option>
                    <option value="nominal" {{ old('tipe_diskon') === 'nominal' ? 'selected' : '' }}>Nominal (Rp)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="nilai_diskon" class="form-label small mb-1">Nilai</label>
                <input type="number" id="nilai_diskon" name="nilai_diskon" class="form-control form-control-sm font-mono"
                       placeholder="10" value="{{ old('nilai_diskon') }}" min="1" required>
            </div>
            <div class="col-md-2">
                <label for="tanggal_berakhir" class="form-label small mb-1">Berakhir</label>
                <input type="date" id="tanggal_berakhir" name="tanggal_berakhir" class="form-control form-control-sm font-mono"
                       value="{{ old('tanggal_berakhir') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-nk-primary btn-sm w-100">Tambah</button>
            </div>
        </div>
    </form>

    <div class="nk-card overflow-hidden">
        @if(count($vouchers) > 0)
            <div class="table-responsive">
                <table class="nk-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Diskon</th>
                            <th>Berakhir</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($vouchers as $voucher)
                            <tr>
                                <td class="font-mono fw-bold">{{ $voucher['kode'] }}</td>
                                <td class="font-mono">
                                    {{ $voucher['tipe_diskon'] === 'persen' ? $voucher['nilai_diskon'].'%' : 'Rp '.number_format($voucher['nilai_diskon'], 0, ',', '.') }}
                                </td>
                                <td class="font-mono small text-secondary">
                                    {{ !empty($voucher['tanggal_berakhir']) ? \Carbon\Carbon::parse($voucher['tanggal_berakhir'])->format('d M Y') : '-' }}
                                </td>
                                <td>
                                    <span class="nk-badge {{ !empty($voucher['aktif']) ? 'nk-badge-success' : 'nk-badge-neutral' }}">
                                        {{ !empty($voucher['aktif']) ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form action="{{ route('admin.vouchers.toggle', $voucher['kode']) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-nk-secondary py-1 px-2 small">
                                                {{ !empty($voucher['aktif']) ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.vouchers.destroy', $voucher['kode']) }}" method="POST"
                                              onsubmit="return confirm('Hapus voucher {{ $voucher['kode'] }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-nk-secondary py-1 px-2 small text-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-4 text-center text-secondary small">Belum ada voucher.</div>
        @endif
    </div>
</div>
@endsection
