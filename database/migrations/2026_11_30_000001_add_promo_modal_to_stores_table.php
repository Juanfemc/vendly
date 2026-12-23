<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->boolean('promo_modal_enabled')->default(false)->after('logo_image');
            $table->string('promo_modal_image')->nullable()->after('promo_modal_enabled');
            $table->string('promo_modal_link')->nullable()->after('promo_modal_image');
            $table->string('promo_modal_frequency')->default('session')->after('promo_modal_link');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn([
                'promo_modal_enabled',
                'promo_modal_image',
                'promo_modal_link',
                'promo_modal_frequency',
            ]);
        });
    }
};
