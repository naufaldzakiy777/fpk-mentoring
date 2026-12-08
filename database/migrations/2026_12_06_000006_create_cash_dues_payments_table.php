<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_dues_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('cash_dues_periods')->restrictOnDelete();
            $table->foreignId('fpk_member_id')->constrained('fpk_members')->restrictOnDelete();
            $table->enum('status', ['paid', 'reversed'])->default('paid');
            $table->unsignedBigInteger('amount');
            $table->foreignId('finance_entry_id')->unique()->constrained('finance_entries')->restrictOnDelete();
            $table->foreignId('reversal_entry_id')->nullable()->unique()->constrained('finance_entries')->restrictOnDelete();
            $table->timestamp('paid_at');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['period_id', 'fpk_member_id']);
            $table->index(['period_id', 'status']);
            $table->index('fpk_member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_dues_payments');
    }
};
