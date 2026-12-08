<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('page_visits')) {
            Schema::table('page_visits', function (Blueprint $table) {
                $table->index(['created_at', 'event_type'], 'pv_created_event_idx');
                $table->index(['session_id', 'created_at'], 'pv_session_created_idx');
                $table->index(['product_id', 'event_type'], 'pv_product_event_idx');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index(['archived_at', 'commercial_status'], 'ord_arch_comm_idx');
                $table->index(['logistics_status', 'created_at'], 'ord_log_created_idx');
                $table->index('customer_phone', 'ord_phone_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('page_visits')) {
            Schema::table('page_visits', function (Blueprint $table) {
                $table->dropIndex('pv_created_event_idx');
                $table->dropIndex('pv_session_created_idx');
                $table->dropIndex('pv_product_event_idx');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex('ord_arch_comm_idx');
                $table->dropIndex('ord_log_created_idx');
                $table->dropIndex('ord_phone_idx');
            });
        }
    }
};
