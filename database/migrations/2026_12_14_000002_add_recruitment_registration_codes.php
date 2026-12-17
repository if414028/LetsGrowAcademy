<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_registration_sequences', function (Blueprint $table) {
            $table->string('dst_code')->primary();
            $table->unsignedBigInteger('last_number');
        });

        Schema::table('recruitment_leads', function (Blueprint $table) {
            $table->string('registration_code', 280)->nullable()->unique();
        });

        Schema::table('crm_registration_tombstones', function (Blueprint $table) {
            $table->string('registration_id', 280)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('recruitment_registration_sequences')->exists()) {
            throw new RuntimeException('Registration codes have been issued and must be preserved.');
        }

        Schema::table('crm_registration_tombstones', function (Blueprint $table) {
            $table->string('registration_id', 40)->change();
        });

        Schema::table('recruitment_leads', function (Blueprint $table) {
            $table->dropUnique(['registration_code']);
            $table->dropColumn('registration_code');
        });

        Schema::dropIfExists('recruitment_registration_sequences');
    }
};
