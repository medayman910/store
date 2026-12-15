<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abandoned_checkouts', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 120)->index();
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 40)->index();
            $table->string('normalized_phone', 24)->index();
            $table->string('city', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('locale', 5)->default('fr');
            $table->json('items_json')->nullable();
            $table->string('primary_item_summary', 220)->nullable();
            $table->decimal('estimated_total', 10, 2)->default(0);
            $table->string('status', 24)->default('abandoned')->index();
            $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('source_url', 255)->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->unsignedTinyInteger('reminder_count')->default(0);
            $table->text('recovery_notes')->nullable();
            $table->timestamp('last_activity_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abandoned_checkouts');
    }
};
