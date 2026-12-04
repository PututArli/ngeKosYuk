<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesPemilikResource;
use App\Models\Pembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelolaPembayaranController extends Controller
{
    use AuthorizesPemilikResource;

    /**
     * Tampilkan daftar konfirmasi pembayaran dari penyewa.
     */
    public function index(Request $request): View
    {
        $daftarKos = $this->currentUser()->kos()->get();
        $kosIds = $daftarKos->pluck('id');

        $baseQuery = Pembayaran::whereHas('sewa', function ($q) use ($kosIds) {
            $q->whereIn('kos_id', $kosIds);
        })->with(['sewa.penyewa', 'sewa.kamar', 'sewa.kos']);

        $stats = Pembayaran::ringkasanStatus(
            Pembayaran::whereHas('sewa', fn ($q) => $q->whereIn('kos_id', $kosIds))
        );
        $totalPembayaran = $stats['total'];
        $totalPending = $stats['pending'];
        $totalDiverifikasi = $stats['diverifikasi'];
        $totalDitolak = $stats['ditolak'];
        $totalNominalMasuk = $stats['nominal'];

        // Query dengan filter
        $query = clone $baseQuery;

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('kos_id')) {
            $kosId = $request->input('kos_id');
            $query->whereHas('sewa', function ($q) use ($kosId) {
                $q->where('kos_id', $kosId);
            });
        }

        if ($request->filled('metode')) {
            $query->where('metode_pembayaran', $request->input('metode'));
        }

        if ($request->filled('q')) {
            $keyword = $request->input('q');
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('sewa.penyewa', function ($p) use ($keyword) {
                    $p->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('nomor_hp', 'like', "%{$keyword}%");
                })->orWhereHas('sewa.kamar', function ($k) use ($keyword) {
                    $k->where('nomor_kamar', 'like', "%{$keyword}%");
                })->orWhere('keterangan', 'like', "%{$keyword}%");
            });
        }

        $pembayarans = $query->latest('tanggal_bayar')->latest('id')->paginate(10)->withQueryString();

        return view('pemilik.pembayaran.index', compact(
            'pembayarans',
            'daftarKos',
            'totalPembayaran',
            'totalPending',
            'totalDiverifikasi',
            'totalDitolak',
            'totalNominalMasuk'
        ));
    }

    /**
     * Tampilkan halaman kwitansi resmi pembayaran untuk pemilik kos.
     */
    public function kwitansi(Pembayaran $pembayaran): View
    {
        $this->ensurePembayaranBelongsToUser($pembayaran);

        $pembayaran->loadMissing(['sewa.penyewa', 'sewa.kamar.kos.pemilik']);

        return view('pembayaran.kwitansi', compact('pembayaran'));
    }

    /**
     * Konfirmasi dan verifikasi pembayaran penyewa.
     */
    public function verifikasi(Pembayaran $pembayaran): RedirectResponse
    {
        $this->ensurePembayaranBelongsToUser($pembayaran);

        if ($pembayaran->status !== 'pending') {
            return redirect()->back()->with('error', 'Hanya pembayaran dengan status Menunggu yang dapat diverifikasi.');
        }

        $pembayaran->update(['status' => 'diverifikasi']);

        if ($pembayaran->sewa && $pembayaran->sewa->kamar && $pembayaran->sewa->kamar->status !== 'terisi') {
            $pembayaran->sewa->kamar->update(['status' => 'terisi']);
        }

        $namaPenyewa = $pembayaran->sewa->penyewa->name ?? 'Penyewa';
        $nominal = number_format($pembayaran->jumlah, 0, ',', '.');

        return redirect()->back()
            ->with('success', "Pembayaran {$pembayaran->kode_invoice} sebesar Rp {$nominal} dari {$namaPenyewa} berhasil diverifikasi!");
    }

    /**
     * Tolak bukti pembayaran dari penyewa.
     */
    public function tolak(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $this->ensurePembayaranBelongsToUser($pembayaran);

        if ($pembayaran->status !== 'pending') {
            return redirect()->back()->with('error', 'Hanya pembayaran dengan status Menunggu yang dapat ditolak.');
        }

        $validated = $request->validate([
            'alasan_penolakan' => 'nullable|string|max:500',
        ]);

        $catatanBaru = ! empty($validated['alasan_penolakan'])
            ? $pembayaran->appendKeterangan('[Ditolak Pemilik: '.$validated['alasan_penolakan'].']')
            : $pembayaran->keterangan;

        $pembayaran->update([
            'status' => 'ditolak',
            'keterangan' => $catatanBaru,
        ]);

        $namaPenyewa = $pembayaran->sewa->penyewa->name ?? 'Penyewa';

        return redirect()->back()
            ->with('success', "Pembayaran dari {$namaPenyewa} telah ditolak.");
    }

    /**
     * Pastikan pembayaran terkait dengan kos milik pemilik yang sedang login.
     */
    private function ensurePembayaranBelongsToUser(Pembayaran $pembayaran): void
    {
        $pembayaran->loadMissing(['sewa.kos', 'sewa.penyewa']);

        $this->ensureOwnedKos(
            $pembayaran->sewa?->kos,
            'Anda tidak memiliki hak akses untuk memverifikasi data pembayaran ini.'
        );
    }
}
