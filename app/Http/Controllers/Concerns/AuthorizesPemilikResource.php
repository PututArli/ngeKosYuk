<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Kos;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait AuthorizesPemilikResource
{
    /**
     * Ambil pengguna yang sedang masuk dengan tipe User eksplisit.
     */
    protected function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /**
     * Pastikan properti kos milik pemilik yang sedang masuk.
     */
    protected function ensureOwnedKos(?Kos $kos, string $message = 'Anda tidak memiliki hak akses untuk mengelola data ini.'): void
    {
        if (! $kos || $kos->user_id !== $this->currentUser()->id) {
            abort(403, $message);
        }
    }
}
