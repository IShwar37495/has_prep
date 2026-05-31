<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_project_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('study_project_items')->cascadeOnDelete();
            $table->foreignId('quiz_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 24);
            $table->string('name');
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();

            $table->index(['study_project_id', 'parent_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_project_items');
    }
};
