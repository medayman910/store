<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_documents')) {
            Schema::create('order_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->string('document_type', 40)->index(); // invoice, preparation_slip, delivery_note, shipping_label
                $table->string('document_number', 60)->unique();
                $table->unsignedInteger('reprint_count')->default(0);
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('snapshot')->nullable();
                $table->timestamp('issued_at')->useCurrent();
                $table->timestamp('last_printed_at')->nullable();
                $table->timestamps();

                $table->unique(['order_id', 'document_type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_documents');
    }
};
