<?php

namespace App\Models;

use Database\Factories\KosFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kos extends Model
{
    /** @use HasFactory<KosFactory> */
    use HasFactory;

    protected $table = 'kos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama_kos',
        'alamat',
        'deskripsi',
        'tipe_kos',
        'foto',
        'is_blacklisted',
        'alasan_blacklist',
        'blacklisted_at',
        'blacklisted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_kos' => 'string',
            'is_blacklisted' => 'boolean',
            'blacklisted_at' => 'datetime',
        ];
    }

    public const DEFAULT_FOTO_URL = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=900&q=80';

    public function scopeTidakDiblacklist($query)
    {
        return $query->where('is_blacklisted', false);
    }

    public function scopeDiblacklist($query)
    {
        return $query->where('is_blacklisted', true);
    }

    /**
     * URL publik foto kos (mendukung URL eksternal maupun path storage lokal).
     */
    public function getFotoUrlAttribute(): string
    {
        if (! $this->foto) {
            return self::DEFAULT_FOTO_URL;
        }

        return str_starts_with($this->foto, 'http')
            ? $this->foto
            : asset('storage/'.$this->foto);
    }

    /**
     * Class badge semantik untuk tipe penghuni kos.
     */
    public function tipeBadgeClass(): string
    {
        return match ($this->tipe_kos) {
            'putra' => 'nk-badge-info',
            'putri' => 'nk-badge-teal',
            default => 'nk-badge-neutral',
        };
    }

    /**
     * Label singkat tipe penghuni kos.
     */
    public function tipeLabel(bool $withPrefix = false): string
    {
        $label = match ($this->tipe_kos) {
            'putra' => 'Putra',
            'putri' => 'Putri',
            default => 'Campur',
        };

        return $withPrefix ? 'Kos '.$label : $label;
    }

    public function blacklistedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blacklisted_by');
    }


    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias user pemilik kos.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Daftar kamar di kos ini.
     */
    public function kamars(): HasMany
    {
        return $this->hasMany(Kamar::class);
    }

    /**
     * Daftar sewa di kos ini.
     */
    public function sewas(): HasMany
    {
        return $this->hasMany(Sewa::class);
    }

    /**
     * Daftar ulasan untuk kos ini.
     */
    public function ulasans(): HasMany
    {
        return $this->hasMany(Ulasan::class);
    }
}
