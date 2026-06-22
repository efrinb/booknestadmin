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
        Schema::create('fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('library_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('days_overdue');
            $table->decimal('per_day_amount', 8, 2);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('waived_amount', 10, 2)->default(0.00);
            $table->decimal('payable_amount', 10, 2);
            $table->enum('status', ['pending', 'paid', 'waived', 'partial'])->default('pending');
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('waived_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'idx_fines_user_status');
            $table->index(['library_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
