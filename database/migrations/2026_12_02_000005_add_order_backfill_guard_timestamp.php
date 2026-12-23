<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        foreach (['order_payment_status_initial_backfills', 'order_payment_status_null_backfills'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'order_updated_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->timestamp('order_updated_at')->nullable();
                });
            }

            // Existing backups do not contain the original timestamp. Leave it null so rollback skips them safely.
        }
    }

    public function down(): void
    {
        foreach (['order_payment_status_initial_backfills', 'order_payment_status_null_backfills'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'order_updated_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('order_updated_at');
                });
            }
        }
    }
};
