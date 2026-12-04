<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Pembayaran;
use App\Models\Sewa;
use App\Models\Ulasan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PemilikController extends Controller
{
    /**
     * Tampilkan ringkasan dashboard pemilik kos.
     */
    public function dashboard(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $daftarKos = $user->kos()->with('kamars')->get();
        $kosBlacklisted = $daftarKos->where('is_blacklisted', true)->values();
        $kosIds = $daftarKos->pluck('id');
        $semuaKamar = $daftarKos->flatMap->kamars;

        $totalKos = $daftarKos->count();
        $totalKamar = $semuaKamar->count();
        $kamarTersedia = $semuaKamar->where('status', 'tersedia')->count();
        $kamarTerisi = $semuaKamar->where('status', 'terisi')->count();

        $kamarTerbaru = Kamar::whereIn('kos_id', $kosIds)
            ->with('kos')
            ->latest()
            ->take(6)
            ->get();

        $sewaPendingCount = Sewa::whereIn('kos_id', $kosIds)->where('status', 'pending')->count();
        $sewaTerbaru = Sewa::whereIn('kos_id', $kosIds)
            ->with(['penyewa', 'kamar', 'kos'])
            ->latest()
            ->take(5)
            ->get();

        $pembayaranPendingCount = Pembayaran::whereHas('sewa', function ($q) use ($kosIds) {
            $q->whereIn('kos_id', $kosIds);
        })->where('status', 'pending')->count();

        $totalUlasan = Ulasan::whereIn('kos_id', $kosIds)->count();
        $rataRataRating = $totalUlasan > 0 ? round(Ulasan::whereIn('kos_id', $kosIds)->avg('rating'), 1) : 0;

        return view('pemilik.dashboard', compact(
            'daftarKos',
            'kosBlacklisted',
            'totalKos',
            'totalKamar',
            'kamarTersedia',
            'kamarTerisi',
            'kamarTerbaru',
            'sewaPendingCount',
            'sewaTerbaru',
            'pembayaranPendingCount',
            'totalUlasan',
            'rataRataRating'
        ));
    }

    /**
     * Tambah kos baru cepat (jika pemilik belum memiliki kos).
     */
    public function quickStoreKos(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kos' => 'required|string|max:255',
            'alamat' => 'required|string|max:500',
            'tipe_kos' => 'required|in:putra,putri,campur',
            'deskripsi' => 'nullable|string|max:1000',
            'foto' => 'nullable|url|max:255',
            'foto_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $fotoPath = $validated['foto'] ?? null;
        if ($request->hasFile('foto_file')) {
            $fotoPath = $request->file('foto_file')->store('foto_kos', 'public');
        }

        $user->kos()->create([
            'nama_kos' => $validated['nama_kos'],
            'alamat' => $validated['alamat'],
            'tipe_kos' => $validated['tipe_kos'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'foto' => $fotoPath,
        ]);

        return redirect()->back()->with('success', 'Kos berhasil didaftarkan! Sekarang Anda dapat menambahkan kamar.');
    }
}
