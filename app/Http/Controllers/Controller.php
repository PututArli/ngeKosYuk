<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    protected function ensureOwnedKos(?Kos $kos, string $message): void
    {
        if (! $kos || (int) $kos->user_id !== (int) Auth::id()) {
            abort(403, $message);
        }
    }
}
