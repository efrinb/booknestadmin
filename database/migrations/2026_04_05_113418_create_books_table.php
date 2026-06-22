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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('isbn', 20)->nullable();
            $table->string('title');
            $table->string('author');
            $table->string('publisher')->nullable();
            $table->year('published_year')->nullable();
            $table->string('genre', 100)->nullable();
            $table->string('language', 50)->default('English');
            $table->text('description')->nullable();
            $table->string('cover_url')->nullable();
            $table->unsignedSmallInteger('total_copies')->default(0);
            $table->unsignedSmallInteger('available_copies')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['library_id', 'is_active']);
            $table->index(['library_id', 'isbn']);
            $table->fullText(['title', 'author', 'isbn']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
