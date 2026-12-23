<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('order_status_histories')) {
            return;
        }

        if (! Schema::hasTable('order_payment_status_initial_backfills')) {
            Schema::create('order_payment_status_initial_backfills', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->unsignedBigInteger('order_id')->primary();
                $table->string('payment_status')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('order_updated_at')->nullable();
            });
        }

        // Orders explicitly marked as paid in the legacy WhatsApp flow were the manual confirmation.
        DB::table('orders')
            ->where('payment_method', 'whatsapp')
            ->where('status', 'pagado')
            ->where(function ($query) {
                $query->where('payment_status', 'not_required')
                    ->orWhereNull('payment_status');
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('order_payment_status_initial_backfills')
                    ->whereColumn('order_payment_status_initial_backfills.order_id', 'orders.id');
            })
            ->orderBy('id')
            ->select(['id', 'payment_status', 'paid_at', 'updated_at'])
            ->chunkById(500, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('order_payment_status_initial_backfills')->insert([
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
            ->where(function ($query) {
                $query->where('payment_status', 'not_required')
                    ->orWhereNull('payment_status');
            })
            ->update([
                'payment_status' => 'approved',
                'paid_at' => DB::raw('COALESCE(paid_at, created_at)'),
            ]);

        DB::table('orders')
            ->select(['id', 'status', 'payment_status', 'created_at'])
            ->orderBy('id')
            ->chunkById(500, function ($orders) {
                $now = now();

                foreach ($orders as $order) {
                    $exists = DB::table('order_status_histories')
                        ->where('order_id', $order->id)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('order_status_histories')->insert([
                        'order_id' => $order->id,
                        'status' => $order->status,
                        'payment_status' => $order->payment_status,
                        'changed_by' => null,
                        'note' => 'Historial inicial migrado (normalización 2026-12-02).',
                        'created_at' => $order->created_at ?: $now,
                        'updated_at' => $order->created_at ?: $now,
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasTable('order_payment_status_initial_backfills')) {
            DB::table('order_payment_status_initial_backfills')->orderBy('order_id')->chunkById(500, function ($orders) {
                foreach ($orders as $order) {
                    if ($order->order_updated_at === null) {
                        continue;
                    }

                    $query = DB::table('orders')
                        ->where('id', $order->order_id)
                        ->where('updated_at', $order->order_updated_at);
                    $query->update([
                            'payment_status' => $order->payment_status,
                            'paid_at' => $order->paid_at,
                        ]);
                }
            }, 'order_id');

            Schema::dropIfExists('order_payment_status_initial_backfills');
        }

        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        DB::table('order_status_histories')
            ->where('note', 'Historial inicial migrado (normalización 2026-12-02).')
            ->delete();
    }
};
