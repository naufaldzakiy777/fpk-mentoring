<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_dues_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->date('period_date');
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('amount')->default(3000);
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'period_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_dues_periods');
    }
};
