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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('principal', 15, 2);
            $table->decimal('annual_interest_rate', 8, 4);
            $table->unsignedInteger('term_months');
            $table->date('start_date');
            $table->decimal('monthly_payment', 15, 2)->nullable();
            $table->timestamps();

            // Every loan-listing query filters by user_id and orders by
            // created_at (latest()); a composite index serves both.
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
