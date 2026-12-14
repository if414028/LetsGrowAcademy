<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recruitment_leads', function (Blueprint $table) {
            $table->timestamp('consented_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep the column nullable if registrations were created without consent timestamps.
        if (DB::table('recruitment_leads')->whereNull('consented_at')->exists()) {
            return;
        }

        Schema::table('recruitment_leads', function (Blueprint $table) {
            $table->timestamp('consented_at')->nullable(false)->change();
        });
    }
};
