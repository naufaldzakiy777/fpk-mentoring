<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fpk_members', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->unsignedTinyInteger('generation');
            $table->string('position', 80)->nullable();
            $table->string('division', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['generation', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fpk_members');
    }
};
