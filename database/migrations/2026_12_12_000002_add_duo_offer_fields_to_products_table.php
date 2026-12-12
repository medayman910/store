<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('duo_offer_enabled')->default(false)->after('allow_preorder');
            $table->unsignedTinyInteger('duo_offer_min_qty')->default(2)->after('duo_offer_enabled');
            $table->decimal('duo_offer_percent', 5, 2)->default(10.00)->after('duo_offer_min_qty');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['duo_offer_enabled', 'duo_offer_min_qty', 'duo_offer_percent']);
        });
    }
};
