<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Pembayaran;
use App\Models\Sewa;
use App\Models\Ulasan;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $userStats = User::selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN role = 'pemilik' THEN 1 ELSE 0 END), 0) as pemilik,
            COALESCE(SUM(CASE WHEN role = 'penyewa' THEN 1 ELSE 0 END), 0) as penyewa
        ")->first();

        $totalUsers = (int) ($userStats->total ?? 0);
        $totalPemilik = (int) ($userStats->pemilik ?? 0);
        $totalPenyewa = (int) ($userStats->penyewa ?? 0);

        $totalKos = Kos::count();
        $totalBlacklisted = Kos::diblacklist()->count();

        $kamarStats = Kamar::ringkasanStatus();
        $totalKamar = $kamarStats['total'];
        $kamarTersedia = $kamarStats['tersedia'];
        $kamarTerisi = $kamarStats['terisi'];

        $sewaStats = Sewa::ringkasanStatus();
        $sewaAktif = $sewaStats['disetujui'];
        $sewaPending = $sewaStats['pending'];

        $bayarStats = Pembayaran::ringkasanStatus();
        $pembayaranPending = $bayarStats['pending'];
        $totalPendapatanPlatform = $bayarStats['nominal'];

        $sewaTerbaru = Sewa::with(['penyewa', 'kamar.kos'])
            ->latest()
            ->take(6)
            ->get();

        $pembayaranTerbaru = Pembayaran::with(['sewa.penyewa', 'sewa.kamar.kos'])
            ->latest('tanggal_bayar')
            ->latest('id')
            ->take(6)
            ->get();

        $userTerbaru = User::latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalPemilik',
            'totalPenyewa',
            'totalKos',
            'totalBlacklisted',
            'totalKamar',
            'kamarTersedia',
            'kamarTerisi',
            'sewaAktif',
            'sewaPending',
            'pembayaranPending',
            'totalPendapatanPlatform',
            'sewaTerbaru',
            'pembayaranTerbaru',
            'userTerbaru'
        ));
    }

    public function users(Request $request): View
    {
        $userStats = User::selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END), 0) as admin_count,
            COALESCE(SUM(CASE WHEN role = 'pemilik' THEN 1 ELSE 0 END), 0) as pemilik_count,
            COALESCE(SUM(CASE WHEN role = 'penyewa' THEN 1 ELSE 0 END), 0) as penyewa_count
        ")->first();

        $totalUsers = (int) ($userStats->total ?? 0);
        $totalAdmin = (int) ($userStats->admin_count ?? 0);
        $totalPemilik = (int) ($userStats->pemilik_count ?? 0);
        $totalPenyewa = (int) ($userStats->penyewa_count ?? 0);

        $query = User::withCount(['kos', 'sewas']);

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('q')) {
            $keyword = $request->input('q');
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('nomor_hp', 'like', "%{$keyword}%");
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        return view('admin.users.index', compact(
            'users',
            'totalUsers',
            'totalAdmin',
            'totalPemilik',
            'totalPenyewa'
        ));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nomor_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(['admin', 'pemilik', 'penyewa'])],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$validated['name']} ({$validated['role']}) berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nomor_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(['admin', 'pemilik', 'penyewa'])],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        // Prevent the currently signed-in admin from demoting their own role.
        if ($user->id === Auth::id() && $validated['role'] !== 'admin') {
            return redirect()->back()
                ->with('error', 'Anda tidak dapat mengubah peran akun Admin yang sedang digunakan.');
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()
                ->with('error', 'Akun Admin yang sedang aktif tidak dapat dihapus.');
        }

        $nama = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun pengguna {$nama} telah dihapus dari sistem.");
    }

    public function kos(Request $request): View
    {
        $totalKos = Kos::count();
        $totalBlacklisted = Kos::diblacklist()->count();
        $totalKosAktif = $totalKos - $totalBlacklisted;

        $kamarStats = Kamar::ringkasanStatus();
        $totalKamar = $kamarStats['total'];
        $totalTersedia = $kamarStats['tersedia'];
        $totalTerisi = $kamarStats['terisi'];

        $query = Kos::with(['pemilik', 'kamars', 'blacklistedBy'])
            ->withCount([
                'kamars',
                'sewas',
                'ulasans',
                'sewas as sewa_aktif_count' => fn ($q) => $q->where('status', 'disetujui'),
                'sewas as sewa_pending_count' => fn ($q) => $q->where('status', 'pending'),
            ]);

        if ($request->filled('tipe_kos') && in_array($request->input('tipe_kos'), ['putra', 'putri', 'campur'], true)) {
            $query->where('tipe_kos', $request->input('tipe_kos'));
        }

        if ($request->input('status') === 'blacklist') {
            $query->diblacklist();
        } elseif ($request->input('status') === 'aktif') {
            $query->tidakDiblacklist();
        }

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_kos', 'like', "%{$keyword}%")
                    ->orWhere('alamat', 'like', "%{$keyword}%")
                    ->orWhere('alasan_blacklist', 'like', "%{$keyword}%")
                    ->orWhereHas('pemilik', function ($p) use ($keyword) {
                        $p->where('name', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($request->input('status') === 'blacklist') {
            $query->orderByDesc('blacklisted_at')->latest();
        } else {
            $query->latest();
        }

        $daftarKos = $query->paginate(10)->withQueryString();

        return view('admin.kos.index', compact(
            'daftarKos',
            'totalKos',
            'totalKosAktif',
            'totalBlacklisted',
            'totalKamar',
            'totalTersedia',
            'totalTerisi'
        ));
    }

    public function destroyKos(Kos $kos): RedirectResponse
    {
        $hasActiveSewa = $kos->sewas()->whereIn('status', ['pending', 'disetujui'])->exists();

        if ($hasActiveSewa) {
            return redirect()->back()
                ->with('error', "Properti {$kos->nama_kos} tidak dapat dihapus karena masih memiliki kontrak sewa aktif atau menunggu.");
        }

        $namaKos = $kos->nama_kos;
        $kos->delete();

        return redirect()->route('admin.kos.index')
            ->with('success', "Data properti {$namaKos} berhasil dihapus.");
    }

    public function transaksi(Request $request): View
    {
        $tab = $request->input('tab', 'sewa');

        $sewaStats = Sewa::ringkasanStatus();
        $totalSewa = $sewaStats['total'];
        $sewaPending = $sewaStats['pending'];
        $sewaAktif = $sewaStats['disetujui'];

        $bayarStats = Pembayaran::ringkasanStatus();
        $totalPembayaran = $bayarStats['total'];
        $bayarPending = $bayarStats['pending'];
        $totalNominalLunas = $bayarStats['nominal'];

        $sewas = null;
        $pembayarans = null;
        $ulasans = null;
        $totalUlasan = Ulasan::count();

        if ($tab === 'sewa') {
            $sewaQuery = Sewa::with(['penyewa', 'kamar.kos.pemilik']);
            if ($request->filled('status')) {
                $sewaQuery->where('status', $request->input('status'));
            }
            if ($request->filled('q')) {
                $keyword = $request->input('q');
                $sewaQuery->where(function ($q) use ($keyword) {
                    $q->whereHas('penyewa', fn ($p) => $p->where('name', 'like', "%{$keyword}%"))
                        ->orWhereHas('kos', fn ($k) => $k->where('nama_kos', 'like', "%{$keyword}%"))
                        ->orWhereHas('kamar', fn ($km) => $km->where('nomor_kamar', 'like', "%{$keyword}%"));
                });
            }
            $sewas = $sewaQuery->latest()->paginate(10, ['*'], 'sewa_page')->withQueryString();
        } elseif ($tab === 'pembayaran') {
            $bayarQuery = Pembayaran::with(['sewa.penyewa', 'sewa.kamar.kos.pemilik']);
            if ($request->filled('status')) {
                $bayarQuery->where('status', $request->input('status'));
            }
            if ($request->filled('q')) {
                $keyword = $request->input('q');
                $bayarQuery->where(function ($q) use ($keyword) {
                    $q->whereHas('sewa.penyewa', fn ($p) => $p->where('name', 'like', "%{$keyword}%"))
                        ->orWhereHas('sewa.kamar.kos', fn ($k) => $k->where('nama_kos', 'like', "%{$keyword}%"))
                        ->orWhere('keterangan', 'like', "%{$keyword}%");
                });
            }
            $pembayarans = $bayarQuery->latest('tanggal_bayar')->latest('id')->paginate(10, ['*'], 'bayar_page')->withQueryString();
        } else {
            $ulasans = Ulasan::with(['penyewa', 'kos'])
                ->latest()
                ->paginate(10, ['*'], 'ulasan_page')
                ->withQueryString();
            $totalUlasan = $ulasans->total();
        }

        return view('admin.transaksi.index', compact(
            'tab',
            'totalSewa',
            'sewaPending',
            'sewaAktif',
            'totalPembayaran',
            'bayarPending',
            'totalNominalLunas',
            'totalUlasan',
            'sewas',
            'pembayarans',
            'ulasans'
        ));
    }

    public function kwitansi(Pembayaran $pembayaran): View
    {
        $pembayaran->loadMissing(['sewa.penyewa', 'sewa.kamar.kos.pemilik']);

        return view('pembayaran.kwitansi', compact('pembayaran'));
    }

    public function destroyUlasan(Ulasan $ulasan): RedirectResponse
    {
        $ulasan->delete();

        return redirect()->route('admin.transaksi.index', ['tab' => 'ulasan'])
            ->with('success', 'Ulasan penghuni telah dihapus oleh moderator Admin.');
    }

    public function vouchers(): View
    {
        $vouchers = Voucher::latest()->get();

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'alpha_dash'],
            'tipe_diskon' => ['required', Rule::in(['persen', 'nominal'])],
            'nilai_diskon' => ['required', 'integer', 'min:1'],
            'tanggal_berakhir' => ['nullable', 'date'],
        ]);

        if ($validated['tipe_diskon'] === 'persen' && $validated['nilai_diskon'] > 100) {
            return back()->withInput()->withErrors(['nilai_diskon' => 'Diskon persentase maksimal 100%.']);
        }

        $kode = strtoupper(trim($validated['kode']));

        if (Voucher::where('kode', $kode)->exists()) {
            return back()->withInput()->withErrors(['kode' => "Kode voucher {$kode} sudah ada."]);
        }

        Voucher::create([
            'kode' => $kode,
            'tipe_diskon' => $validated['tipe_diskon'],
            'nilai_diskon' => (int) $validated['nilai_diskon'],
            'tanggal_berakhir' => $validated['tanggal_berakhir'] ?? null,
            'aktif' => true,
        ]);

        return redirect()->route('admin.vouchers.index')
            ->with('success', "Voucher {$kode} berhasil dibuat.");
    }

    public function toggleVoucher(string $kode): RedirectResponse
    {
        $target = strtoupper($kode);
        $voucher = Voucher::where('kode', $target)->first();

        if (! $voucher) {
            return redirect()->route('admin.vouchers.index')->with('error', 'Voucher tidak ditemukan.');
        }

        $voucher->update(['aktif' => ! $voucher->aktif]);

        return redirect()->route('admin.vouchers.index')->with('success', "Status voucher {$target} diperbarui.");
    }

    public function destroyVoucher(string $kode): RedirectResponse
    {
        $target = strtoupper($kode);
        Voucher::where('kode', $target)->delete();

        return redirect()->route('admin.vouchers.index')->with('success', "Voucher {$target} berhasil dihapus.");
    }

    /**
     * @return array{valid: bool, message: string, voucher_id: ?int, diskon: int, total_akhir: int}
     */
    public static function evaluateVoucher(string $kode, int $jumlah): array
    {
        $voucher = Voucher::where('kode', strtoupper(trim($kode)))->first();

        if (! $voucher) {
            return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan.', 'voucher_id' => null, 'diskon' => 0, 'total_akhir' => $jumlah];
        }

        if (! $voucher->aktif) {
            return ['valid' => false, 'message' => 'Voucher sedang nonaktif.', 'voucher_id' => null, 'diskon' => 0, 'total_akhir' => $jumlah];
        }

        if ($voucher->tanggal_berakhir && now()->toDateString() > $voucher->tanggal_berakhir->toDateString()) {
            return ['valid' => false, 'message' => 'Voucher sudah kedaluwarsa.', 'voucher_id' => null, 'diskon' => 0, 'total_akhir' => $jumlah];
        }

        $diskon = $voucher->tipe_diskon === 'persen'
            ? (int) floor($jumlah * $voucher->nilai_diskon / 100)
            : (int) $voucher->nilai_diskon;

        $diskon = max(0, min($diskon, max(0, $jumlah - 1)));

        return [
            'valid' => true,
            'message' => 'Voucher berhasil diterapkan.',
            'voucher_id' => $voucher->id,
            'diskon' => $diskon,
            'total_akhir' => max(1, $jumlah - $diskon),
        ];
    }

    public function blacklistKos(Request $request, Kos $kos): RedirectResponse
    {
        if ($kos->is_blacklisted) {
            return redirect()->back()
                ->with('info', "Properti {$kos->nama_kos} sudah berstatus diblacklist.");
        }

        $validator = Validator::make(
            $request->all(),
            [
                'alasan_blacklist' => ['required', 'string', 'min:5', 'max:1000'],
                'tolak_sewa_pending' => ['nullable', 'boolean'],
            ],
            [
                'alasan_blacklist.required' => 'Alasan blacklist wajib diisi agar pemilik kos mengetahui penyebab penonaktifan.',
                'alasan_blacklist.min' => 'Alasan blacklist minimal 5 karakter.',
                'alasan_blacklist.max' => 'Alasan blacklist maksimal 1000 karakter.',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator, 'blacklist')
                ->withInput()
                ->with('blacklist_kos_id', $kos->id);
        }

        $validated = $validator->validated();
        $alasan = trim($validated['alasan_blacklist']);
        $tolakPending = $request->boolean('tolak_sewa_pending');
        $ditolakCount = 0;

        DB::transaction(function () use ($kos, $alasan, $tolakPending, &$ditolakCount) {
            $kos->update([
                'is_blacklisted' => true,
                'alasan_blacklist' => $alasan,
                'blacklisted_at' => now(),
                'blacklisted_by' => Auth::id(),
            ]);

            if ($tolakPending) {
                $pendingSewas = $kos->sewas()->where('status', 'pending')->get();
                foreach ($pendingSewas as $sewa) {
                    $sewa->update([
                        'status' => 'ditolak',
                        'catatan' => $sewa->appendCatatan('[Ditolak otomatis oleh sistem: properti kos diblacklist admin]'),
                    ]);
                    $ditolakCount++;
                }
            }
        });

        $pesan = "Properti {$kos->nama_kos} berhasil diblacklist dan disembunyikan dari katalog publik.";
        if ($ditolakCount > 0) {
            $pesan .= " {$ditolakCount} pengajuan sewa menunggu ditolak otomatis.";
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function pulihkanKos(Kos $kos): RedirectResponse
    {
        if (! $kos->is_blacklisted) {
            return redirect()->back()
                ->with('info', "Properti {$kos->nama_kos} saat ini sudah aktif dan tidak diblacklist.");
        }

        $kos->update([
            'is_blacklisted' => false,
            'alasan_blacklist' => null,
            'blacklisted_at' => null,
            'blacklisted_by' => null,
        ]);

        return redirect()->back()
            ->with('success', "Blacklist properti {$kos->nama_kos} berhasil dicabut. Properti kini kembali tampil di katalog.");
    }
}

