<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blacklisted_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 16)->default('phone'); // phone | ip
            $table->string('value', 120);
            $table->string('reason', 255)->nullable();
            $table->unsignedInteger('blocked_attempts')->default(0);
            $table->timestamp('last_blocked_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'value']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('risk_score')->default(0)->after('source_ip');
            $table->string('risk_level', 16)->default('low')->after('risk_score')->index();
            $table->json('risk_flags')->nullable()->after('risk_level');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['risk_score', 'risk_level', 'risk_flags']);
        });
        Schema::dropIfExists('blacklisted_entries');
    }
};
