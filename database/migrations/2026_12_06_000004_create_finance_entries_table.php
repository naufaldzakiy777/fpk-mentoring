<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_entries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique();
            $table->enum('type', ['income', 'expense', 'reversal']);
            $table->foreignId('category_id')->constrained('finance_categories')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('entry_date');
            $table->string('description', 500);
            $table->string('receipt_path', 255)->nullable();
            $table->foreignId('reverses_entry_id')->nullable()->unique()->constrained('finance_entries')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['entry_date', 'id']);
            $table->index(['type', 'entry_date']);
            $table->index(['category_id', 'entry_date']);
        });

        $this->createImmutabilityTriggers();
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_finance_entries_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_finance_entries_no_delete');
        }

        Schema::dropIfExists('finance_entries');
    }

    private function createImmutabilityTriggers(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        // Enforce append-only immutability at the database engine layer.
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared("
                CREATE TRIGGER trg_finance_entries_no_update
                BEFORE UPDATE ON finance_entries
                FOR EACH ROW
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Immutable ledger: finance_entries cannot be updated'
            ");

            DB::unprepared("
                CREATE TRIGGER trg_finance_entries_no_delete
                BEFORE DELETE ON finance_entries
                FOR EACH ROW
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Immutable ledger: finance_entries cannot be deleted'
            ");
        } elseif ($driver === 'sqlite') {
            DB::unprepared("
                CREATE TRIGGER trg_finance_entries_no_update
                BEFORE UPDATE ON finance_entries
                BEGIN
                    SELECT RAISE(ABORT, 'Immutable ledger: finance_entries cannot be updated');
                END
            ");

            DB::unprepared("
                CREATE TRIGGER trg_finance_entries_no_delete
                BEFORE DELETE ON finance_entries
                BEGIN
                    SELECT RAISE(ABORT, 'Immutable ledger: finance_entries cannot be deleted');
                END
            ");
        }
    }
};
