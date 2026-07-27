<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalClientContract extends Model
{
    protected $fillable = [
        'rental_client_id', 'rental_client_vehicle_id', 'car_id', 'crm_external_id', 'contract_number',
        'rent_start', 'rent_end', 'first_payment_date', 'payment_day',
        'monthly_amount', 'weekly_amount', 'period_weeks',
        'first_payment', 'term_years', 'overpayment_rate', 'total_amount', 'currency',
        'buyout_sum', 'car_cost', 'markup', 'extra_expenses', 'extra_expenses_note',
        'buyout_option', 'preset_key', 'rent_type', 'period_unit', 'payment_period', 'interest_type',
        'mileage_limit', 'excess_mileage_rate', 'deposit_amount', 'deposit_currency',
        'create_maintenance_deposit', 'one_time_commission', 'penalty_rate', 'penalty_after_days',
        'auto_renew', 'renew_term',
        'status', 'notes', 'calculation_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'rent_start' => 'date',
            'rent_end' => 'date',
            'first_payment_date' => 'date',
            'monthly_amount' => 'decimal:2',
            'weekly_amount' => 'decimal:2',
            'first_payment' => 'decimal:2',
            'overpayment_rate' => 'decimal:4',
            'total_amount' => 'decimal:2',
            'buyout_sum' => 'decimal:2',
            'car_cost' => 'decimal:2',
            'markup' => 'decimal:2',
            'extra_expenses' => 'decimal:2',
            'buyout_option' => 'boolean',
            'calculation_snapshot' => 'array',
            'mileage_limit' => 'integer',
            'excess_mileage_rate' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'create_maintenance_deposit' => 'boolean',
            'one_time_commission' => 'decimal:4',
            'penalty_rate' => 'decimal:4',
            'penalty_after_days' => 'integer',
            'payment_day' => 'integer',
            'auto_renew' => 'boolean',
            'renew_term' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(RentalClient::class, 'rental_client_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(RentalClientVehicle::class, 'rental_client_vehicle_id');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RentalClientPayment::class, 'rental_client_contract_id')->orderBy('due_date');
    }

    public function rentPayments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->payments()->where('type', 'rent');
    }

    public function depositPayments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->payments()->where('type', 'deposit');
    }

    public function toBalancePayments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->payments()->where('type', 'to_balance');
    }

    public function toSpendPayments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->payments()->where('type', 'to_spend');
    }

    public function toBalanceFundedTotal(): float
    {
        return (float) $this->toBalancePayments()->where('status', 'paid')->sum('amount');
    }

    public function toBalanceUsedTotal(): float
    {
        return (float) $this->toSpendPayments()->where('status', 'paid')->sum('amount');
    }

    public function toBalanceRemaining(): float
    {
        return round($this->toBalanceFundedTotal() - $this->toBalanceUsedTotal(), 2);
    }

    public function downPayments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->payments()->where('type', 'down_payment');
    }

    public function scopeRentOnly($query)
    {
        return $query->where('buyout_option', false);
    }

    public function scopeBuyoutOnly($query)
    {
        return $query->where('buyout_option', true);
    }

    public function isBuyout(): bool
    {
        return (bool) $this->buyout_option;
    }

    public function paymentPeriodLabel(): string
    {
        return (string) (config('client_portal.buyout_payment_periods.'.$this->payment_period)
            ?? $this->periodLabel());
    }

    public function termYearsLabel(): string
    {
        return (string) (config('client_portal.buyout_term_years.'.$this->term_years)
            ?? ($this->term_years ? $this->term_years.' р.' : '—'));
    }

    public function interestTypeLabel(): string
    {
        return (string) (config('client_portal.buyout_interest_types.'.$this->interest_type)
            ?? ($this->interest_type ?: '—'));
    }

    public function ratePercent(): float
    {
        return round(((float) $this->overpayment_rate) * 100, 1);
    }

    public function amountToPayoff(): float
    {
        return (float) ($this->calculation_snapshot['amount_to_finance'] ?? max(0, (float) $this->total_amount - (float) $this->first_payment));
    }

    public function schedulePaidTotal(): float
    {
        return (float) $this->rentPayments()->where('status', 'paid')->sum('amount');
    }

    public function scheduleRemainingTotal(): float
    {
        return (float) $this->rentPayments()->whereIn('status', ['pending', 'overdue'])->sum('amount');
    }

    public function downPaymentPaidTotal(): float
    {
        return (float) $this->downPayments()->where('status', 'paid')->sum('amount');
    }

    public function progressPercent(): float
    {
        $total = (float) $this->total_amount;
        if ($total <= 0) {
            return 0;
        }
        $paid = $this->downPaymentPaidTotal() + $this->schedulePaidTotal();

        return min(100, round(($paid / $total) * 100, 1));
    }

    public function periodLabel(): string
    {
        return (string) (config('client_portal.rent_period_units.'.$this->period_unit) ?? ($this->period_weeks ? $this->period_weeks.' тиж.' : '—'));
    }

    public function rentTypeLabel(): string
    {
        return (string) (config('client_portal.rent_types.'.$this->rent_type) ?? ($this->rent_type ?: '—'));
    }

    public function depositPaidTotal(): float
    {
        return (float) $this->depositPayments()->where('status', 'paid')->sum('amount');
    }

    public function depositBalance(): float
    {
        return $this->depositPaidTotal(); // used = 0 for now
    }

    public function depositUsedTotal(): float
    {
        return 0.0;
    }

    public function depositLimit(): float
    {
        return (float) ($this->deposit_amount ?? 0);
    }

    public function statusLabel(): string
    {
        return (string) (config('client_portal.contract_statuses.'.$this->status) ?? $this->status);
    }

    public function visitDayLabel(): string
    {
        if (! $this->rent_start) {
            return '—';
        }

        return $this->rent_start->locale('uk')->isoFormat('dddd');
    }

    public function durationDays(): int
    {
        if (! $this->rent_start) {
            return 0;
        }

        $end = $this->rent_end && $this->rent_end->greaterThan($this->rent_start)
            ? $this->rent_end
            : now();

        return max(1, $this->rent_start->diffInDays($end) + 1);
    }

    public function dailyRate(): float
    {
        $period = (float) ($this->monthly_amount ?? 0);
        if ($period <= 0) {
            return 0.0;
        }

        $days = match ($this->period_unit) {
            'day' => 1,
            'week' => 7,
            'month' => 30,
            default => max(1, ((int) ($this->period_weeks ?: 4)) * 7),
        };

        return round($period / $days, 2);
    }

    public function money(float|string|null $amount, ?string $currency = null): string
    {
        $cur = strtoupper($currency ?: ($this->currency ?: 'UAH'));

        return $cur.' '.number_format((float) $amount, 2, '.', ',');
    }

    public function currentRentPeriod(): ?RentalClientPayment
    {
        return $this->rentPayments()
            ->whereIn('status', ['pending', 'overdue'])
            ->orderBy('due_date')
            ->first()
            ?? $this->rentPayments()->orderByDesc('due_date')->first();
    }

    public function displayCarTitle(): string
    {
        $vehicle = $this->vehicle;
        if ($vehicle) {
            $title = trim($vehicle->title());
            if ($title !== '') {
                return $title;
            }
        }

        $car = $this->car ?? $vehicle?->catalogCar;
        if ($car) {
            return $car->title();
        }

        return '—';
    }

    public function displayPlateRaw(): ?string
    {
        $vehicle = $this->vehicle;
        if ($vehicle?->plate_number) {
            return $vehicle->plate_number;
        }

        $car = $this->car ?? $vehicle?->catalogCar;

        return $car?->plateRaw();
    }

    public function displayPlateFormatted(): ?string
    {
        $raw = $this->displayPlateRaw();
        if (! $raw) {
            return null;
        }

        $clean = strtoupper(preg_replace('/[^A-ZА-ЯІЇЄҐ0-9]/ui', '', $raw) ?? '');
        $map = ['А' => 'A', 'В' => 'B', 'Е' => 'E', 'І' => 'I', 'К' => 'K', 'М' => 'M', 'Н' => 'H', 'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'Х' => 'X'];
        $clean = strtr($clean, $map);
        if (preg_match('/^([A-Z]{2})(\d{4})([A-Z]{2})$/', $clean, $m)) {
            return $m[1].' '.$m[2].' '.$m[3];
        }

        return $clean !== '' ? $clean : null;
    }
}
