<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Pembayaran;
use App\Models\Sewa;
use App\Models\Ulasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PenyewaController extends Controller
{
    /**
     * Halaman publik utama untuk menjelajah kos sebelum masuk.
     */
    public function landing()
    {
        $rekomendasiKos = Schema::hasTable('kos')
            ? Kos::with(['kamars', 'ulasans'])->latest()->paginate(6)
            : collect();

        return view('landing', compact('rekomendasiKos'));
    }

    /**
     * Dashboard penyewa - menampilkan rekomendasi kos.
     */
    public function dashboard()
    {
        $rekomendasiKos = Kos::with(['kamars' => function ($query) {
            $query->where('status', 'tersedia');
        }, 'ulasans'])
            ->whereHas('kamars', function ($query) {
                $query->where('status', 'tersedia');
            })
            ->take(8)
            ->get();

        $kos = $rekomendasiKos;

        return view('penyewa.dashboard', compact('kos', 'rekomendasiKos'));
    }

    /**
     * Cari kos dengan filter (lokasi, harga, tipe, periode).
     */
    public function cariKos(Request $request)
    {
        $query = Kos::with(['kamars', 'ulasans']);

        // Filter berdasarkan lokasi (pencarian di nama_kos dan alamat)
        if ($request->filled('lokasi')) {
            $lokasi = $request->input('lokasi');
            $query->where(function ($q) use ($lokasi) {
                $q->where('nama_kos', 'like', "%{$lokasi}%")
                    ->orWhere('alamat', 'like', "%{$lokasi}%");
            });
        }

        // Filter berdasarkan tipe kos (dukung parameter 'tipe_kos' dan 'penghuni')
        $tipeKos = $request->input('tipe_kos', $request->input('penghuni'));
        if (!empty($tipeKos)) {
            $query->where('tipe_kos', strtolower($tipeKos));
        }

        // Filter berdasarkan harga minimum
        if ($request->filled('harga_min')) {
            $query->whereHas('kamars', function ($q) use ($request) {
                $q->where('status', 'tersedia')
                    ->where('harga_per_bulan', '>=', (int) $request->input('harga_min'));
            });
        }

        // Filter berdasarkan harga maksimum
        if ($request->filled('harga_max')) {
            $query->whereHas('kamars', function ($q) use ($request) {
                $q->where('status', 'tersedia')
                    ->where('harga_per_bulan', '<=', (int) $request->input('harga_max'));
            });
        }

        // Sorting
        if ($request->input('sort') === 'termurah') {
            $query->withMin(['kamars as min_harga' => function ($q) {
                $q->where('status', 'tersedia');
            }], 'harga_per_bulan')->orderBy('min_harga', 'asc');
        } elseif ($request->input('sort') === 'termahal') {
            $query->withMax(['kamars as max_harga' => function ($q) {
                $q->where('status', 'tersedia');
            }], 'harga_per_bulan')->orderBy('max_harga', 'desc');
        } else {
            $query->latest();
        }

        $daftarKos = $query->paginate(12)->withQueryString();
        $kos = $daftarKos;

        return view('penyewa.cari-kos', compact('kos', 'daftarKos'));
    }

    /**
     * Detail kos beserta daftar kamar.
     */
    public function detailKos(int $kosId)
    {
        $kos = Kos::with([
            'kamars' => function ($query) {
                $query->orderByRaw("CASE WHEN status = 'tersedia' THEN 0 ELSE 1 END")
                    ->orderBy('nomor_kamar');
            },
            'pemilik',
            'user',
            'ulasans.penyewa',
        ])->findOrFail($kosId);

        $kamarTersedia = $kos->kamars->where('status', 'tersedia');
        $rataRating = $kos->ulasans->avg('rating');

        return view('penyewa.detail-kos', compact(
            'kos',
            'kamarTersedia',
            'rataRating'
        ));
    }

    /**
     * Menampilkan form pengajuan sewa.
     */
    public function formPengajuanSewa(int $kamarId)
    {
        $kamar = Kamar::with('kos')->where('status', 'tersedia')->findOrFail($kamarId);

        return view('penyewa.pengajuan-sewa', compact('kamar'));
    }

    /**
     * Menyimpan pengajuan sewa.
     */
    public function ajukanSewa(Request $request)
    {
        $validated = $request->validate([
            'kamar_id' => 'required|exists:kamars,id',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'tanggal_selesai' => 'required|date|after:tanggal_mulai',
            'catatan' => 'nullable|string|max:1000',
        ]);

        // Pastikan kamar masih tersedia
        $kamar = Kamar::where('id', $validated['kamar_id'])
            ->where('status', 'tersedia')
            ->firstOrFail();

        Sewa::create([
            'user_id' => Auth::id(),
            'kamar_id' => $kamar->id,
            'kos_id' => $kamar->kos_id,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'status' => 'pending',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect(url('/penyewa/riwayat-sewa'))
            ->with('success', 'Pengajuan sewa berhasil dikirim. Menunggu persetujuan pemilik.');
    }

    /**
     * Daftar pembayaran & pusat tagihan penyewa.
     */
    public function daftarPembayaran(Request $request)
    {
        $userId = Auth::id();

        $baseQuery = Pembayaran::whereHas('sewa', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->with(['sewa.kamar.kos.pemilik']);

        $stats = Pembayaran::whereHas('sewa', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending,
            COALESCE(SUM(CASE WHEN status = 'diverifikasi' THEN 1 ELSE 0 END), 0) as diverifikasi,
            COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
            COALESCE(SUM(CASE WHEN status = 'diverifikasi' THEN jumlah ELSE 0 END), 0) as nominal
        ")->first();

        $totalTransaksi = (int) ($stats->total ?? 0);
        $totalPending = (int) ($stats->pending ?? 0);
        $totalDiverifikasi = (int) ($stats->diverifikasi ?? 0);
        $totalDitolak = (int) ($stats->ditolak ?? 0);
        $totalNominalLunas = (int) ($stats->nominal ?? 0);

        // Sewa aktif (disetujui) yang dimiliki penyewa untuk akses cepat pembayaran tagihan
        $sewaAktif = Sewa::with(['kamar.kos.pemilik', 'pembayarans'])
            ->where('user_id', $userId)
            ->where('status', 'disetujui')
            ->latest()
            ->get();

        $query = clone $baseQuery;

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $keyword = $request->input('q');
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('sewa.kamar.kos', function ($k) use ($keyword) {
                    $k->where('nama_kos', 'like', "%{$keyword}%");
                })->orWhereHas('sewa.kamar', function ($km) use ($keyword) {
                    $km->where('nomor_kamar', 'like', "%{$keyword}%");
                })->orWhere('keterangan', 'like', "%{$keyword}%");
            });
        }

        $pembayarans = $query->latest('tanggal_bayar')->latest('id')->paginate(10)->withQueryString();

        return view('penyewa.pembayaran', compact(
            'pembayarans',
            'sewaAktif',
            'totalTransaksi',
            'totalPending',
            'totalDiverifikasi',
            'totalDitolak',
            'totalNominalLunas'
        ));
    }

    /**
     * Menampilkan form pembayaran untuk sewa tertentu.
     */
    public function formPembayaran(int $sewaId)
    {
        $sewa = Sewa::with(['kamar.kos.pemilik', 'pembayarans' => function ($q) {
            $q->latest('tanggal_bayar')->latest('id');
        }])
            ->where('user_id', Auth::id())
            ->where('status', 'disetujui')
            ->findOrFail($sewaId);

        $durasiBulan = max(1, (int) round($sewa->tanggal_mulai->diffInDays($sewa->tanggal_selesai) / 30));
        $hargaPerBulan = (int) ($sewa->kamar->harga_per_bulan ?? 0);
        $totalKontrak = $durasiBulan * $hargaPerBulan;
        $totalTerbayar = (int) $sewa->pembayarans->where('status', 'diverifikasi')->sum('jumlah');
        $totalMenunggu = (int) $sewa->pembayarans->where('status', 'pending')->sum('jumlah');
        $sisaTagihan = max(0, $totalKontrak - $totalTerbayar);

        return view('penyewa.form-pembayaran', compact(
            'sewa',
            'durasiBulan',
            'hargaPerBulan',
            'totalKontrak',
            'totalTerbayar',
            'totalMenunggu',
            'sisaTagihan'
        ));
    }

    /**
     * Cek validitas kode voucher secara langsung (AJAX).
     */
    public function cekVoucher(Request $request)
    {
        $validated = $request->validate([
            'kode_voucher' => 'required|string|max:30',
            'jumlah' => 'required|integer|min:1',
        ]);

        $result = AdminController::evaluateVoucher($validated['kode_voucher'], (int) $validated['jumlah']);

        return response()->json($result, $result['valid'] ? 200 : 422);
    }

    /**
     * Menyimpan pembayaran dengan upload bukti.
     */
    public function bayar(Request $request)
    {
        $validated = $request->validate([
            'sewa_id' => 'required|exists:sewas,id',
            'jumlah' => 'required|integer|min:1',
            'metode_pembayaran' => 'required|in:transfer_bank,e_wallet,tunai',
            'bukti_pembayaran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:2048',
            'tanggal_bayar' => 'required|date',
            'keterangan' => 'nullable|string|max:1000',
            'kode_voucher' => 'nullable|string|max:30',
        ]);

        // Pastikan sewa milik penyewa yang sedang login dan sudah disetujui
        $sewa = Sewa::where('id', $validated['sewa_id'])
            ->where('user_id', Auth::id())
            ->where('status', 'disetujui')
            ->firstOrFail();

        $jumlahAkhir = (int) $validated['jumlah'];
        $voucherId = null;
        $diskon = 0;
        $keterangan = $validated['keterangan'] ?? '';

        if (! empty($validated['kode_voucher'])) {
            $hasilVoucher = AdminController::evaluateVoucher($validated['kode_voucher'], $jumlahAkhir);
            if (! $hasilVoucher['valid']) {
                return back()->withInput()->withErrors(['kode_voucher' => $hasilVoucher['message']]);
            }

            $voucherId = $hasilVoucher['voucher_id'];
            $diskon = $hasilVoucher['diskon'];
            $jumlahAkhir = $hasilVoucher['total_akhir'];
            $kodeUpper = strtoupper(trim($validated['kode_voucher']));
            $infoDiskon = '[Voucher: '.$kodeUpper.' (-Rp '.number_format($diskon, 0, ',', '.').')]';
            $keterangan = trim($keterangan ? $keterangan.' '.$infoDiskon : $infoDiskon);
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti_pembayaran', 'public');
        }

        $pembayaran = Pembayaran::create([
            'sewa_id' => $sewa->id,
            'voucher_id' => $voucherId,
            'jumlah' => $jumlahAkhir,
            'diskon' => $diskon,
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'bukti_pembayaran' => $buktiPath,
            'status' => 'pending',
            'tanggal_bayar' => $validated['tanggal_bayar'],
            'keterangan' => $keterangan !== '' ? $keterangan : null,
        ]);

        return redirect(url('/penyewa/pembayaran'))
            ->with('success', "Pembayaran ({$pembayaran->kode_invoice}) berhasil dikirim dan sedang menunggu verifikasi pemilik kos.");
    }

    /**
     * Tampilkan kwitansi resmi pembayaran untuk penyewa.
     */
    public function kwitansiPembayaran(int $pembayaranId)
    {
        $pembayaran = Pembayaran::with(['sewa.penyewa', 'sewa.kamar.kos.pemilik'])
            ->findOrFail($pembayaranId);

        if (!$pembayaran->sewa || $pembayaran->sewa->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat kwitansi ini.');
        }

        return view('pembayaran.kwitansi', compact('pembayaran'));
    }

    /**
     * Riwayat sewa penyewa.
     */
    public function riwayatSewa()
    {
        $sewas = Sewa::with(['kamar.kos', 'pembayarans'])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('penyewa.riwayat-sewa', compact('sewas'));
    }

    /**
     * Menampilkan form ulasan.
     */
    public function formUlasan(int $sewaId)
    {
        $sewa = Sewa::with('kamar.kos')
            ->where('user_id', Auth::id())
            ->whereIn('status', ['disetujui', 'selesai'])
            ->findOrFail($sewaId);

        // Cek apakah sudah pernah memberi ulasan
        $sudahUlasan = Ulasan::where('sewa_id', $sewaId)
            ->where('user_id', Auth::id())
            ->exists();

        if ($sudahUlasan) {
            return redirect(url('/penyewa/riwayat-sewa'))
                ->with('info', 'Anda sudah memberikan ulasan untuk sewa ini.');
        }

        return view('penyewa.form-ulasan', compact('sewa'));
    }

    /**
     * Menyimpan ulasan.
     */
    public function simpanUlasan(Request $request)
    {
        $validated = $request->validate([
            'sewa_id' => 'required|exists:sewas,id',
            'kos_id' => 'required|exists:kos,id',
            'rating' => 'required|integer|min:1|max:5',
            'komentar' => 'required|string|max:2000',
        ]);

        // Pastikan sewa milik penyewa yang login
        $sewa = Sewa::where('id', $validated['sewa_id'])
            ->where('user_id', Auth::id())
            ->whereIn('status', ['disetujui', 'selesai'])
            ->firstOrFail();

        // Cek duplikasi ulasan
        $sudahUlasan = Ulasan::where('sewa_id', $sewa->id)
            ->where('user_id', Auth::id())
            ->exists();

        if ($sudahUlasan) {
            return redirect(url('/penyewa/riwayat-sewa'))
                ->with('info', 'Anda sudah memberikan ulasan untuk sewa ini.');
        }

        Ulasan::create([
            'user_id' => Auth::id(),
            'kos_id' => $validated['kos_id'],
            'sewa_id' => $sewa->id,
            'rating' => $validated['rating'],
            'komentar' => $validated['komentar'],
        ]);

        return redirect(url('/penyewa/riwayat-sewa'))
            ->with('success', 'Ulasan berhasil disimpan. Terima kasih atas ulasan Anda!');
    }
}
