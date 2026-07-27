<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RentalClient extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'project_id', 'bot_id', 'uuid', 'crm_external_id', 'crm_synced_at', 'link_token',
        'full_name', 'last_name', 'first_name', 'patronymic',
        'email', 'passport_number', 'passport_issued_by',
        'address_registered', 'address_residence', 'tax_id', 'driver_license',
        'birth_date', 'taxi_experience_years', 'city_knowledge',
        'telegram_user_id', 'telegram_chat_id',
        'status', 'notifications_enabled', 'notes', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'notifications_enabled' => 'boolean',
            'crm_synced_at' => 'datetime',
            'birth_date' => 'date',
            'taxi_experience_years' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function bot(): BelongsTo
    {
        return $this->belongsTo(Bot::class);
    }

    public function phones(): HasMany
    {
        return $this->hasMany(RentalClientPhone::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(RentalClientVehicle::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(RentalClientContract::class);
    }

    public function insurances(): HasMany
    {
        return $this->hasMany(RentalClientInsurance::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(RentalClientMaintenance::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RentalClientPayment::class);
    }

    /**
     * Платежі графіка оренди/викупу для клієнтського бота (без депозиту, внеску, ТО-балансу).
     *
     * @return \Illuminate\Database\Eloquent\Builder<\App\Models\RentalClientPayment>
     */
    public function schedulePaymentsQuery()
    {
        $contract = $this->activeContract();

        $query = RentalClientPayment::query()
            ->where('rental_client_id', $this->id)
            ->where('type', 'rent');

        if (! $contract) {
            return $query;
        }

        $hasLinked = RentalClientPayment::query()
            ->where('rental_client_contract_id', $contract->id)
            ->where('type', 'rent')
            ->exists();

        if ($hasLinked) {
            return $query->where('rental_client_contract_id', $contract->id);
        }

        // Legacy: платежі без contract_id до міграції звʼязку
        return $query->where(function ($q) use ($contract) {
            $q->where('rental_client_contract_id', $contract->id)
                ->orWhereNull('rental_client_contract_id');
        });
    }

    public function nextSchedulePayment(): ?RentalClientPayment
    {
        return $this->schedulePaymentsQuery()
            ->whereIn('status', ['pending', 'overdue'])
            ->orderBy('due_date')
            ->first();
    }

    public function pendingScheduleCount(): int
    {
        return $this->schedulePaymentsQuery()
            ->whereIn('status', ['pending', 'overdue'])
            ->count();
    }

    public function remainingScheduleAmount(): float
    {
        $contract = $this->activeContract();

        if ($contract?->total_amount) {
            $paid = $this->schedulePaymentsQuery()
                ->where('status', 'paid')
                ->sum('amount');

            // Перший внесок (якщо є) враховуємо в загальній сумі договору, але не в графіку rent
            $downPaid = 0.0;
            if ($contract->isBuyout()) {
                $downPaid = (float) $contract->downPayments()->where('status', 'paid')->sum('amount');
            }

            return max(0, (float) $contract->total_amount - (float) $paid - $downPaid);
        }

        return (float) $this->schedulePaymentsQuery()
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('amount');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(RentalClientInvoice::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(ClientNotificationLog::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(RentalClientMedia::class)->orderBy('sort');
    }

    public function currentVehicle(): ?RentalClientVehicle
    {
        $fromContract = $this->activeContract()?->vehicle;
        if ($fromContract) {
            return $fromContract;
        }

        return $this->vehicles()->where('is_current', true)->first()
            ?? $this->vehicles()->latest()->first();
    }

    public function activeContract(): ?RentalClientContract
    {
        return $this->contracts()->where('status', 'active')->latest('rent_start')->first();
    }

    public function isTelegramLinked(): bool
    {
        return $this->telegram_chat_id !== null || $this->telegram_user_id !== null;
    }

    public function resolveTelegramChatId(): ?int
    {
        if ($this->telegram_chat_id) {
            return (int) $this->telegram_chat_id;
        }

        if ($this->telegram_user_id) {
            return (int) $this->telegram_user_id;
        }

        return null;
    }

    public function displayName(): string
    {
        $parts = array_filter([$this->last_name, $this->first_name, $this->patronymic]);
        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return (string) ($this->full_name ?: 'Клієнт #'.$this->id);
    }

    public function shortName(): string
    {
        $parts = array_filter([$this->last_name, $this->first_name]);
        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return $this->displayName();
    }

    public function statusLabel(): string
    {
        return (string) (config('client_portal.client_statuses.'.$this->status) ?? $this->status);
    }

    public function cityKnowledgeLabel(): string
    {
        if (! $this->city_knowledge) {
            return '—';
        }

        return (string) (config('client_portal.city_knowledge.'.$this->city_knowledge) ?? $this->city_knowledge);
    }

    public function primaryPhone(): ?RentalClientPhone
    {
        return $this->phones->firstWhere('is_primary') ?? $this->phones->first();
    }

    public function primaryPhotoUrl(): ?string
    {
        $photo = $this->relationLoaded('media')
            ? $this->media->firstWhere('kind', 'photo')
            : $this->media()->where('kind', 'photo')->first();

        return $photo?->publicUrl();
    }

    public function syncFullNameFromParts(): void
    {
        $parts = array_filter([$this->last_name, $this->first_name, $this->patronymic]);
        if ($parts !== []) {
            $this->full_name = implode(' ', $parts);
        }
    }
}
