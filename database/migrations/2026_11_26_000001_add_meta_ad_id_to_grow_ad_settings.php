<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grow_ad_settings', function (Blueprint $table) {
            $table->string('meta_ad_id', 40)->nullable();
        });

        // Only copy an existing ID when the user's ads agree. Keep legacy IDs intact.
        DB::table('grow_ad_settings')->orderBy('id')->chunkById(100, function ($settings) {
            foreach ($settings as $setting) {
                $ids = DB::table('grow_ad_placements as placement')
                    ->join('grow_ad_campaigns as campaign', 'campaign.id', '=', 'placement.campaign_id')
                    ->where('campaign.user_id', $setting->user_id)
                    ->whereNotNull('placement.meta_ad_id')->where('placement.meta_ad_id', '!=', '')
                    ->distinct()->limit(2)->pluck('placement.meta_ad_id');

                if ($ids->count() === 1 && preg_match('/^[0-9]{5,40}$/', $ids->first())) {
                    DB::table('grow_ad_settings')->where('id', $setting->id)->update(['meta_ad_id' => $ids->first()]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('grow_ad_settings', function (Blueprint $table) {
            $table->dropColumn('meta_ad_id');
        });
    }
};
