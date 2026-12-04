<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            if (! Schema::hasColumn('kos', 'blacklisted_at')) {
                $table->timestamp('blacklisted_at')->nullable()->after('alasan_blacklist');
            }

            if (! Schema::hasColumn('kos', 'blacklisted_by')) {
                $table->foreignId('blacklisted_by')
                    ->nullable()
                    ->after('blacklisted_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            $table->index('is_blacklisted', 'kos_is_blacklisted_index');
        });
    }

    public function down(): void
    {
        Schema::table('kos', function (Blueprint $table) {
            $table->dropIndex('kos_is_blacklisted_index');

            if (Schema::hasColumn('kos', 'blacklisted_by')) {
                $table->dropConstrainedForeignId('blacklisted_by');
            }

            if (Schema::hasColumn('kos', 'blacklisted_at')) {
                $table->dropColumn('blacklisted_at');
            }
        });
    }
};
