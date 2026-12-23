<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (! Schema::hasTable('order_payment_status_null_backfills')) {
            Schema::create('order_payment_status_null_backfills', function (Blueprint $table) {
                $table->unsignedBigInteger('order_id')->primary();
                $table->string('payment_status')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('order_updated_at')->nullable();
            });
        }

        DB::table('orders')
            ->where('payment_method', 'whatsapp')
            ->where('status', 'pagado')
            ->whereNull('payment_status')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('order_payment_status_null_backfills')
                    ->whereColumn('order_payment_status_null_backfills.order_id', 'orders.id');
            })
            ->orderBy('id')
            ->select(['id', 'payment_status', 'paid_at', 'updated_at'])
            ->chunkById(500, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('order_payment_status_null_backfills')->insert([
                        'order_id' => $order->id,
                        'payment_status' => $order->payment_status,
                        'paid_at' => $order->paid_at,
                        'order_updated_at' => $order->updated_at,
                    ]);
                }
            });

        DB::table('orders')
            ->where('payment_method', 'whatsapp')
            ->where('status', 'pagado')
            ->whereNull('payment_status')
            ->update([
                'payment_status' => 'approved',
                'paid_at' => DB::raw('COALESCE(paid_at, created_at)'),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('order_payment_status_null_backfills')) {
            return;
        }

        DB::table('order_payment_status_null_backfills')->orderBy('order_id')->chunkById(500, function ($orders) {
            foreach ($orders as $order) {
                if ($order->order_updated_at === null) {
                    continue;
                }

                $query = DB::table('orders')
                    ->where('id', $order->order_id)
                    ->where('payment_method', 'whatsapp')
                    ->where('status', 'pagado');
                $query = $query->where('updated_at', $order->order_updated_at);
                $query->update([
                        'payment_status' => $order->payment_status,
                        'paid_at' => $order->paid_at,
                    ]);
            }
        }, 'order_id');

        Schema::dropIfExists('order_payment_status_null_backfills');
    }
};
