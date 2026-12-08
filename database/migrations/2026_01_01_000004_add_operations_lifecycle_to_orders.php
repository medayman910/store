<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'commercial_status')) {
                $table->string('commercial_status', 40)->default('new')->after('status');
            }
            if (! Schema::hasColumn('orders', 'fulfillment_status')) {
                $table->string('fulfillment_status', 40)->default('stock_allocation')->after('commercial_status');
            }
            if (! Schema::hasColumn('orders', 'logistics_status')) {
                $table->string('logistics_status', 40)->default('not_shipped')->after('fulfillment_status');
            }
            if (! Schema::hasColumn('orders', 'financial_status')) {
                $table->string('financial_status', 40)->default('unpaid')->after('logistics_status');
            }
            if (! Schema::hasColumn('orders', 'carrier_name')) {
                $table->string('carrier_name', 80)->nullable()->after('financial_status');
            }
            if (! Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number', 100)->nullable()->after('carrier_name');
            }
            if (! Schema::hasColumn('orders', 'confirmation_attempts')) {
                $table->unsignedSmallInteger('confirmation_attempts')->default(0)->after('tracking_number');
            }
            if (! Schema::hasColumn('orders', 'callback_at')) {
                $table->timestamp('callback_at')->nullable()->after('confirmation_attempts');
            }
            if (! Schema::hasColumn('orders', 'cancellation_reason')) {
                $table->string('cancellation_reason', 255)->nullable()->after('callback_at');
            }
            if (! Schema::hasColumn('orders', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('cancellation_reason');
            }
        });

        if (! Schema::hasTable('order_status_logs')) {
            Schema::create('order_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('pillar', 30)->index(); // commercial, fulfillment, logistics, financial, confirmation, archive
                $table->string('from_status', 50)->nullable();
                $table->string('to_status', 50);
                $table->text('reason')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Safely backfill existing orders so 4-pillar statuses match their current legacy status
        DB::table('orders')->get()->each(function ($o) {
            [$com, $ful, $log, $fin] = match ($o->status) {
                'a_confirmer' => ['confirmation_pending', 'stock_allocation', 'not_shipped', 'unpaid'],
                'confirmee' => ['confirmed', 'stock_allocation', 'not_shipped', 'unpaid'],
                'en_preparation' => ['confirmed', 'preparation', 'not_shipped', 'unpaid'],
                'expediee' => ['confirmed', 'ready_for_shipment', 'shipped', 'unpaid'],
                'livree' => ['completed', 'ready_for_shipment', 'delivered', 'cod_collected'],
                'annulee' => ['cancelled', 'stock_allocation', 'not_shipped', 'unpaid'],
                'retournee' => ['cancelled', 'ready_for_shipment', 'returned', 'unpaid'],
                default => ['new', 'stock_allocation', 'not_shipped', 'unpaid'],
            };

            DB::table('orders')->where('id', $o->id)->update([
                'commercial_status' => $com,
                'fulfillment_status' => $ful,
                'logistics_status' => $log,
                'financial_status' => $fin,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');

        Schema::table('orders', function (Blueprint $table) {
            $cols = [
                'commercial_status', 'fulfillment_status', 'logistics_status', 'financial_status',
                'carrier_name', 'tracking_number', 'confirmation_attempts', 'callback_at',
                'cancellation_reason', 'archived_at',
            ];
            foreach ($cols as $c) {
                if (Schema::hasColumn('orders', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
