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
        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('user_id')->after('id')->constrained()->cascadeOnDelete();
            $table->string('name')->after('user_id');
            $table->decimal('principal', 15, 2)->after('name');
            $table->decimal('annual_interest_rate', 8, 4)->after('principal');
            $table->unsignedInteger('term_months')->after('annual_interest_rate');
            $table->date('start_date')->after('term_months');
            $table->decimal('monthly_payment', 15, 2)->nullable()->after('start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['name', 'principal', 'annual_interest_rate', 'term_months', 'start_date', 'monthly_payment']);
        });
    }
};
