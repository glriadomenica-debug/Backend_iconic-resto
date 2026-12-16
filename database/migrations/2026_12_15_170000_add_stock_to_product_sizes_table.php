<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('product_sizes', 'stock')) {
            Schema::table('product_sizes', function (Blueprint $table) {
                $table->unsignedInteger('stock')->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_sizes', 'stock')) {
            Schema::table('product_sizes', function (Blueprint $table) {
                $table->dropColumn('stock');
            });
        }
    }
};
