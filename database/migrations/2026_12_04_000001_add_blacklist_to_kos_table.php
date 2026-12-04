<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->boolean('is_blacklisted')->default(false)->after('foto');
            $table->text('alasan_blacklist')->nullable()->after('is_blacklisted');
        });
    }

    public function down(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->dropColumn(['is_blacklisted', 'alasan_blacklist']);
        });
    }
};
