<?php

namespace App\Models;

use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    /** @use HasFactory<LoanFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'principal',
        'annual_interest_rate',
        'term_months',
        'start_date',
        'monthly_payment',
    ];

    protected function casts(): array
    {
        return [
            'principal' => 'decimal:2',
            'annual_interest_rate' => 'decimal:4',
            'term_months' => 'integer',
            'start_date' => 'date',
            'monthly_payment' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('payment_number');
    }
}
