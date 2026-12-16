<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payment_verification')
            ->whereNotNull('verified_by')
            ->whereNotIn('verified_by', function ($query) {
                $query->select('id')->from('users');
            })
            ->update(['verified_by' => null]);

        Schema::table('payment_verification', function (Blueprint $table) {
            $table->foreign('verified_by')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_verification', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
        });
    }
};
