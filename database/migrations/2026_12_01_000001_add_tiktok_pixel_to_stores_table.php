<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        Schema::table('stores', function (Blueprint $table) {
            if (! Schema::hasColumn('stores', 'tiktok_pixel_id')) {
                $table->string('tiktok_pixel_id', 100)->nullable()->after('meta_pixel_id');
            }

            if (! Schema::hasColumn('stores', 'tiktok_events_api_token')) {
                $table->text('tiktok_events_api_token')->nullable()->after('tiktok_pixel_id');
            }

            if (! Schema::hasColumn('stores', 'tiktok_test_event_code')) {
                $table->string('tiktok_test_event_code', 100)->nullable()->after('tiktok_events_api_token');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('stores')) {
            return;
        }

        Schema::table('stores', function (Blueprint $table) {
            foreach (['tiktok_test_event_code', 'tiktok_events_api_token', 'tiktok_pixel_id'] as $column) {
                if (Schema::hasColumn('stores', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
