<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_dispatch_items', function (Blueprint $table) {
            $table->string('color_value')->nullable()->after('classification_value');
        });
    }

    public function down(): void
    {
        Schema::table('production_dispatch_items', function (Blueprint $table) {
            $table->dropColumn('color_value');
        });
    }
};
