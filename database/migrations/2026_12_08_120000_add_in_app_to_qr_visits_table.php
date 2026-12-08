<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether the scan opened inside an app's built-in browser (Instagram,
     * Messenger, TikTok...), which got the "open the store" page instead of the
     * redirect. Rows from before this column are plain redirects: false. A
     * constant default is a metadata-only change in Postgres, no table rewrite.
     */
    public function up(): void
    {
        Schema::table('qr_visits', function (Blueprint $table) {
            $table->boolean('in_app')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('qr_visits', function (Blueprint $table) {
            $table->dropColumn('in_app');
        });
    }
};
