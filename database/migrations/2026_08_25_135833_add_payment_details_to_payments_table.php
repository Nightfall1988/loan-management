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
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('loan_id')->after('id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('payment_number')->after('loan_id');
            $table->date('payment_date')->after('payment_number');
            $table->decimal('principal_amount', 15, 2)->after('payment_date');
            $table->decimal('interest_amount', 15, 2)->after('principal_amount');
            $table->decimal('total_payment', 15, 2)->after('interest_amount');
            $table->decimal('remaining_balance', 15, 2)->after('total_payment');
            $table->unique(['loan_id', 'payment_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['loan_id', 'payment_number']);
            $table->dropConstrainedForeignId('loan_id');
            $table->dropColumn(['payment_number', 'payment_date', 'principal_amount', 'interest_amount', 'total_payment', 'remaining_balance']);
        });
    }
};
