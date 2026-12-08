<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('viewer')->change();
        });

        DB::table('users')
            ->whereIn('role', ['mentor', 'mentee'])
            ->update(['role' => 'viewer']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'admin', 'bendahara', 'viewer'])
                ->default('viewer')
                ->change();
        });

        if (Schema::hasColumn('mentoring_groups', 'mentor_id')) {
            Schema::table('mentoring_groups', function (Blueprint $table) {
                $table->dropForeign(['mentor_id']);
                $table->dropIndex(['mentor_id']);
                $table->dropColumn('mentor_id');
            });
        }

        if (Schema::hasColumn('group_members', 'mentee_id')) {
            Schema::table('group_members', function (Blueprint $table) {
                $table->dropForeign(['group_id']);
                $table->dropForeign(['mentee_id']);
                $table->dropUnique(['group_id', 'mentee_id']);
            });

            Schema::table('group_members', function (Blueprint $table) {
                $table->renameColumn('mentee_id', 'user_id');
            });

            Schema::table('group_members', function (Blueprint $table) {
                $table->unique(['group_id', 'user_id']);
                $table->foreign('group_id')->references('id')->on('mentoring_groups')->cascadeOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (Schema::hasColumn('attendances', 'mentee_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropForeign(['session_id']);
                $table->dropForeign(['mentee_id']);
                $table->dropUnique(['session_id', 'mentee_id']);
            });

            Schema::table('attendances', function (Blueprint $table) {
                $table->renameColumn('mentee_id', 'user_id');
            });

            Schema::table('attendances', function (Blueprint $table) {
                $table->unique(['session_id', 'user_id']);
                $table->foreign('session_id')->references('id')->on('mentoring_sessions')->cascadeOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('attendances', 'user_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->dropForeign(['session_id']);
                $table->dropForeign(['user_id']);
                $table->dropUnique(['session_id', 'user_id']);
            });

            Schema::table('attendances', function (Blueprint $table) {
                $table->renameColumn('user_id', 'mentee_id');
            });

            Schema::table('attendances', function (Blueprint $table) {
                $table->unique(['session_id', 'mentee_id']);
                $table->foreign('session_id')->references('id')->on('mentoring_sessions')->cascadeOnDelete();
                $table->foreign('mentee_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (Schema::hasColumn('group_members', 'user_id')) {
            Schema::table('group_members', function (Blueprint $table) {
                $table->dropForeign(['group_id']);
                $table->dropForeign(['user_id']);
                $table->dropUnique(['group_id', 'user_id']);
            });

            Schema::table('group_members', function (Blueprint $table) {
                $table->renameColumn('user_id', 'mentee_id');
            });

            Schema::table('group_members', function (Blueprint $table) {
                $table->unique(['group_id', 'mentee_id']);
                $table->foreign('group_id')->references('id')->on('mentoring_groups')->cascadeOnDelete();
                $table->foreign('mentee_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('mentoring_groups', 'mentor_id')) {
            Schema::table('mentoring_groups', function (Blueprint $table) {
                $table->foreignId('mentor_id')->nullable()->after('name')->constrained('users')->nullOnDelete();
                $table->index('mentor_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('mentee')->change();
        });

        DB::table('users')
            ->where('role', 'superadmin')
            ->update(['role' => 'admin']);

        DB::table('users')
            ->whereIn('role', ['bendahara', 'viewer'])
            ->update(['role' => 'mentee']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'mentor', 'mentee'])
                ->default('mentee')
                ->change();
        });
    }
};
