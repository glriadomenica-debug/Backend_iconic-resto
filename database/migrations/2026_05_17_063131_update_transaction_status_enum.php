
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Remove the previous status constraint, if present.
        DB::statement("
            ALTER TABLE transactions
            DROP CONSTRAINT IF EXISTS transactions_status_check
        ");

        // Preserve the column as VARCHAR and allow the restaurant statuses.
        DB::statement("
            ALTER TABLE transactions
            ALTER COLUMN status TYPE VARCHAR(255)
        ");

        DB::statement("
            ALTER TABLE transactions
            ALTER COLUMN status SET DEFAULT 'pending'
        ");

        DB::statement("
            ALTER TABLE transactions
            ADD CONSTRAINT transactions_status_check
            CHECK (
                status IN (
                    'pending',
                    'cooking',
                    'ready',
                    'served',
                    'paid',
                    'cancelled'
                )
            )
        ");
    }

    public function down(): void
    {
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
};
