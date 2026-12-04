<?php

namespace App\Models;

use Database\Factories\KamarFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    /** @use HasFactory<KamarFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kos_id',
        'nomor_kamar',
        'harga_per_bulan',
        'fasilitas',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_per_bulan' => 'integer',
            'status' => 'string',
        ];
    }

    /**
     * Ringkasan jumlah total, tersedia, dan terisi dalam satu query.
     *
     * @return array{total: int, tersedia: int, terisi: int}
     */
    public static function ringkasanStatus(?Builder $query = null): array
    {
        $stats = ($query ?? self::query())->selectRaw("
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END), 0) as tersedia,
            COALESCE(SUM(CASE WHEN status = 'terisi' THEN 1 ELSE 0 END), 0) as terisi
        ")->first();

        return [
            'total' => (int) ($stats->total ?? 0),
            'tersedia' => (int) ($stats->tersedia ?? 0),
            'terisi' => (int) ($stats->terisi ?? 0),
        ];
    }

    /**
     * Kos tempat kamar ini berada.
     */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    /**
     * Daftar sewa untuk kamar ini.
     */
    public function sewas(): HasMany
    {
        return $this->hasMany(Sewa::class);
    }
}
