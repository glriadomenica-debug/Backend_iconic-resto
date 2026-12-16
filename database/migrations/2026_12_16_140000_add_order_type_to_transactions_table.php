<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('order_type')->default('dine_in');
            $table->string('table_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('transactions')
            ->whereNull('table_number')
            ->update(['table_number' => 'Takeaway']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('order_type');
            $table->string('table_number')->nullable(false)->change();
        });
    }
};
