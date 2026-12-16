<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            "SELECT setval(pg_get_serial_sequence('payment_verification', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM payment_verification"
        );
        DB::statement(
            "SELECT setval(pg_get_serial_sequence('products', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM products"
        );
        DB::statement(
            "SELECT setval(pg_get_serial_sequence('staff', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM staff"
        );
    }

    public function down(): void
    {
    }
};
