<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dateTime('result_published_at')->nullable()->after('is_result_published');
        });

        // For quizzes already published before this migration,
        // set result_published_at = now() so existing students keep seeing their results.
        DB::table('quizzes')
            ->where('is_result_published', true)
            ->update(['result_published_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('result_published_at');
        });
    }
};
