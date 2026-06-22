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
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->string('barcode')->unique();
            $table->enum('condition', ['new', 'good', 'fair', 'damaged'])->default('good');
            $table->enum('status', ['available', 'issued', 'reserved', 'lost'])->default('available');
            $table->string('rack_location', 50)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['library_id', 'status']);
            $table->index(['book_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
