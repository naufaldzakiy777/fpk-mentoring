<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mentoring_sessions', 'group_id')) {
            // Separate closures keep FK, index, and column drops valid on both MySQL and SQLite.
            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->dropForeign(['group_id']);
            });

            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->dropUnique(['group_id', 'meeting_number']);
            });

            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->dropColumn('group_id');
            });
        }

        if (! Schema::hasColumn('mentoring_sessions', 'created_by')) {
            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('closed_at')->constrained('users')->nullOnDelete();
                $table->unique('meeting_number');
            });
        }

        Schema::dropIfExists('group_members');
        Schema::dropIfExists('mentoring_groups');
        Schema::dropIfExists('mentoring_programs');

        if (Schema::hasColumn('users', 'reviewed_by')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['reviewed_by']);
            });
        }

        if (Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['status']);
            });

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['status', 'reviewed_at', 'reviewed_by', 'reject_reason']);
            });
        }

        Schema::table('fpk_members', function (Blueprint $table) {
            $table->unique(['generation', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('fpk_members', function (Blueprint $table) {
            $table->dropUnique(['generation', 'name']);
        });

        if (! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('status', ['pending', 'approved', 'rejected'])
                    ->default('approved')
                    ->after('role');
                $table->timestamp('reviewed_at')->nullable()->after('status');
                $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')
                    ->constrained('users')->nullOnDelete();
                $table->string('reject_reason')->nullable()->after('reviewed_by');
                $table->index('status');
            });
        }

        if (! Schema::hasTable('mentoring_programs')) {
            Schema::create('mentoring_programs', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('color_badge', 30)->default('blue');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('mentoring_groups')) {
            Schema::create('mentoring_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->constrained('mentoring_programs')->cascadeOnDelete();
                $table->string('name');
                $table->string('join_code', 12)->unique();
                $table->string('schedule_info')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('group_members')) {
            Schema::create('group_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('group_id')->constrained('mentoring_groups')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamps();

                $table->unique(['group_id', 'user_id']);
            });
        }

        // Clear standalone session rows before restoring the non-nullable group_id foreign key.
        DB::table('attendances')->delete();
        DB::table('mentoring_sessions')->delete();

        if (Schema::hasColumn('mentoring_sessions', 'created_by')) {
            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
            });

            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->dropUnique(['meeting_number']);
            });

            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->dropColumn('created_by');
            });
        }

        if (! Schema::hasColumn('mentoring_sessions', 'group_id')) {
            Schema::table('mentoring_sessions', function (Blueprint $table) {
                $table->foreignId('group_id')->after('id')->constrained('mentoring_groups')->cascadeOnDelete();
                $table->unique(['group_id', 'meeting_number']);
            });
        }
    }
};
