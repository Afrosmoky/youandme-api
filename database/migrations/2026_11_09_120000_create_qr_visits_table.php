<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Acquisition: one row per scan of a printed QR code (/get?s=<source>).
     * Anonymous by design — no IP, no User-Agent, no user or couple reference —
     * so it holds nothing account deletion would have to erase.
     */
    public function up(): void
    {
        Schema::create('qr_visits', function (Blueprint $table) {
            $table->id();
            $table->string('source', 40);
            $table->string('platform', 10);
            $table->string('target', 10);
            $table->timestampTz('created_at')->useCurrent();

            // qr:stats reads a trailing window of days.
            $table->index('created_at');
        });

        DB::statement("ALTER TABLE qr_visits ADD CONSTRAINT qr_visits_platform_check CHECK (platform IN ('ios', 'android', 'other'))");
        DB::statement("ALTER TABLE qr_visits ADD CONSTRAINT qr_visits_target_check CHECK (target IN ('store', 'landing'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_visits');
    }
};
