<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\SewaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sewa extends Model
{
    /** @use HasFactory<SewaFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'kamar_id',
        'kos_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'status' => 'string',
        ];
    }

    /**
     * Ringkasan jumlah sewa berdasarkan status dalam satu query.
     *
     * @return array{total: int, pending: int, disetujui: int, ditolak: int, selesai: int}
     */
    public static function ringkasanStatus(?Builder $query = null): array
    {
        $stats = ($query ?? self::query())->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending,
            COALESCE(SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END), 0) as disetujui,
            COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
            COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) as selesai
        ")->first();

        return [
            'total' => (int) ($stats->total ?? 0),
            'pending' => (int) ($stats->pending ?? 0),
            'disetujui' => (int) ($stats->disetujui ?? 0),
            'ditolak' => (int) ($stats->ditolak ?? 0),
            'selesai' => (int) ($stats->selesai ?? 0),
        ];
    }

    /**
     * Hitung estimasi durasi, total kontrak, total terbayar, dan sisa tagihan.
     *
     * @return array{durasi_bulan: int, harga_per_bulan: int, total_kontrak: int, total_terbayar: int, total_menunggu: int, sisa_tagihan: int}
     */
    public function ringkasanTagihan(): array
    {
        $mulai = $this->tanggal_mulai instanceof Carbon ? $this->tanggal_mulai : Carbon::parse($this->tanggal_mulai);
        $selesai = $this->tanggal_selesai instanceof Carbon ? $this->tanggal_selesai : Carbon::parse($this->tanggal_selesai);

        $durasiBulan = max(1, (int) round($mulai->diffInDays($selesai) / 30));
        $hargaPerBulan = (int) ($this->kamar->harga_per_bulan ?? 0);
        $totalKontrak = $durasiBulan * $hargaPerBulan;
        $totalTerbayar = (int) $this->pembayarans->where('status', 'diverifikasi')->sum('jumlah');
        $totalMenunggu = (int) $this->pembayarans->where('status', 'pending')->sum('jumlah');

        return [
            'durasi_bulan' => $durasiBulan,
            'harga_per_bulan' => $hargaPerBulan,
            'total_kontrak' => $totalKontrak,
            'total_terbayar' => $totalTerbayar,
            'total_menunggu' => $totalMenunggu,
            'sisa_tagihan' => max(0, $totalKontrak - $totalTerbayar),
        ];
    }

    /**
     * Gabungkan catatan tambahan ke catatan sewa eksisting tanpa kehilangan riwayat.
     */
    public function appendCatatan(string $tambahan): string
    {
        $lama = trim((string) $this->catatan);

        return $lama !== '' ? $lama."\n".$tambahan : $tambahan;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'disetujui' => 'nk-badge-success',
            'pending' => 'nk-badge-warning',
            'ditolak' => 'nk-badge-danger',
            default => 'nk-badge-neutral',
        };
    }

    public function statusLabel(bool $panjang = false): string
    {
        return match ($this->status) {
            'disetujui' => 'Disetujui',
            'pending' => $panjang ? 'Menunggu Konfirmasi' : 'Menunggu',
            'ditolak' => 'Ditolak',
            default => 'Selesai',
        };
    }

    /**
     * Penyewa yang mengajukan sewa.
     */
    public function penyewa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Kamar yang disewa.
     */
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class);
    }

    /**
     * Kos terkait sewa ini.
     */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    /**
     * Daftar pembayaran untuk sewa ini.
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /**
     * Ulasan untuk sewa ini.
     */
    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class);
    }
}
