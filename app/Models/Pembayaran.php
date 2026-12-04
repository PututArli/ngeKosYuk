<?php

namespace App\Models;

use Database\Factories\PembayaranFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    /** @use HasFactory<PembayaranFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sewa_id',
        'voucher_id',
        'jumlah',
        'diskon',
        'metode_pembayaran',
        'bukti_pembayaran',
        'status',
        'tanggal_bayar',
        'keterangan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'diskon' => 'integer',
            'tanggal_bayar' => 'date',
            'metode_pembayaran' => 'string',
            'status' => 'string',
        ];
    }

    /**
     * Sewa terkait pembayaran ini.
     */
    public function sewa(): BelongsTo
    {
        return $this->belongsTo(Sewa::class);
    }

    /**
     * Voucher yang digunakan pada pembayaran ini.
     */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
     /**
     * Ringkasan statistik pembayaran berdasarkan status dan total nominal diverifikasi.
     *
     * @return array{total: int, pending: int, diverifikasi: int, ditolak: int, nominal: int}
     */
    public static function ringkasanStatus(?Builder $query = null): array
    {
        $stats = ($query ?? self::query())->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending,
            COALESCE(SUM(CASE WHEN status = 'diverifikasi' THEN 1 ELSE 0 END), 0) as diverifikasi,
            COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) as ditolak,
            COALESCE(SUM(CASE WHEN status = 'diverifikasi' THEN jumlah ELSE 0 END), 0) as nominal
        ")->first();

        return [
            'total' => (int) ($stats->total ?? 0),
            'pending' => (int) ($stats->pending ?? 0),
            'diverifikasi' => (int) ($stats->diverifikasi ?? 0),
            'ditolak' => (int) ($stats->ditolak ?? 0),
            'nominal' => (int) ($stats->nominal ?? 0),
        ];
    }

    public function appendKeterangan(string $tambahan): string
    {
        $lama = trim((string) $this->keterangan);

        return $lama !== '' ? $lama."\n".$tambahan : $tambahan;
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'diverifikasi' => 'nk-badge-success',
            'pending' => 'nk-badge-warning',
            default => 'nk-badge-danger',
        };
    }

    public function statusLabel(bool $panjang = false): string
    {
        return match ($this->status) {
            'diverifikasi' => 'Diverifikasi',
            'pending' => $panjang ? 'Menunggu Konfirmasi' : 'Pending',
            default => 'Ditolak',
        };
    }

    /**
     * Format nomor invoice / kwitansi standar (misal: INV-20261108-0001).
     */
    public function getKodeInvoiceAttribute(): string
    {
        $tanggal = $this->tanggal_bayar
            ? $this->tanggal_bayar->format('Ymd')
            : ($this->created_at ? $this->created_at->format('Ymd') : date('Ymd'));

        return 'INV-' . $tanggal . '-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Label metode pembayaran yang rapi untuk antarmuka.
     */
    public function getLabelMetodeAttribute(): string
    {
        return match ($this->metode_pembayaran) {
            'transfer_bank' => 'Transfer Bank',
            'e_wallet' => 'E-Wallet',
            'tunai' => 'Tunai',
            default => ucwords(str_replace('_', ' ', (string) $this->metode_pembayaran)),
        };
    }
}
