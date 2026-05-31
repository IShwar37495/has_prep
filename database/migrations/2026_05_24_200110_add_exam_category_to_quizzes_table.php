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
        Schema::table('quizzes', function (Blueprint $table) {
            $table->string('exam', 16)->after('name')->index();
            $table->string('category', 32)->after('exam')->index();
            $table->string('subject')->nullable()->after('category')->index();
            $table->unsignedSmallInteger('year')->nullable()->after('subject');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropIndex(['exam']);
            $table->dropIndex(['category']);
            $table->dropIndex(['subject']);
            $table->dropColumn(['exam', 'category', 'subject', 'year']);
        });
    }
};
