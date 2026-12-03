
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Keep status as a VARCHAR column in PostgreSQL.
        DB::statement("
            ALTER TABLE transactions
            ALTER COLUMN status SET DEFAULT 'pending'
        ");

        // Restrict status to the permitted values.
        DB::statement("
            ALTER TABLE transactions
            DROP CONSTRAINT IF EXISTS transactions_status_check
        ");

        DB::statement("
            ALTER TABLE transactions
            ADD CONSTRAINT transactions_status_check
            CHECK (
                status IN (
                    'pending',
                    'paid',
                    'processing',
                    'completed',
                    'cancelled'
                )
            )
        ");
    }

    public function down(): void
    {
        // Remove the restriction but keep the status column.
        DB::statement("
            ALTER TABLE transactions
            DROP CONSTRAINT IF EXISTS transactions_status_check
        ");
    }
};
