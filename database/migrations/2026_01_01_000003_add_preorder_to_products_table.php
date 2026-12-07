<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'allow_preorder')) {
                $table->boolean('allow_preorder')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('products', 'preorder_note_fr')) {
                $table->string('preorder_note_fr')->nullable()->after('allow_preorder');
            }
            if (! Schema::hasColumn('products', 'preorder_note_ar')) {
                $table->string('preorder_note_ar')->nullable()->after('preorder_note_fr');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['allow_preorder', 'preorder_note_fr', 'preorder_note_ar']);
        });
    }
};
