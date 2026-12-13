<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('rule', 64)->index();
            $table->string('channel', 32)->default('system');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient', 120)->nullable();
            $table->string('status', 24)->default('success')->index();
            $table->text('message');
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_logs');
    }
};
