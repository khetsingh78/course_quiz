<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('quizzes', 'total_questions')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->unsignedInteger('total_questions')->nullable()->after('total_marks');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('quizzes', 'total_questions')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->dropColumn('total_questions');
            });
        }
    }
};
