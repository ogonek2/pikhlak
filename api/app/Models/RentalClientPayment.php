<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalClientPayment extends Model
{
    protected $fillable = [
        'rental_client_id', 'rental_client_contract_id', 'crm_external_id',
        'type', 'week_number', 'period_index',
        'amount', 'principal_amount', 'interest_amount', 'currency',
        'due_date', 'period_start', 'period_end',
        'paid_at', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'principal_amount' => 'decimal:2',
            'interest_amount' => 'decimal:2',
            'due_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(RentalClient::class, 'rental_client_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(RentalClientContract::class, 'rental_client_contract_id');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function remainingAmount(): float
    {
        // Simple model: fully paid or full amount due
        return $this->isPaid() ? 0.0 : (float) $this->amount;
    }
}
