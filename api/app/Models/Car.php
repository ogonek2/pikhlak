<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
class Car extends Model
{
    use HasUuid, SoftDeletes;

    public const FLEET_AT_BASE = 'at_base';

    public const FLEET_RENT = 'rent';

    public const FLEET_BUYOUT = 'buyout';

    protected $fillable = [
        'project_id', 'category_id', 'vin', 'make', 'model', 'year',
        'price', 'currency', 'status', 'fleet_status', 'specs', 'import_source',
        'external_id', 'description', 'ai_meta', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_meta' => 'array',
            'specs' => 'array',
            'price' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CarCategory::class, 'category_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(CarMedia::class)->orderBy('sort');
    }

    public function galleryMedia(): HasMany
    {
        return $this->hasMany(CarMedia::class)->where('kind', 'gallery')->orderBy('sort');
    }

    public function documentMedia(): HasMany
    {
        return $this->hasMany(CarMedia::class)->whereIn('kind', ['tech_passport', 'document'])->orderBy('sort');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(CarAttribute::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(RentalClientContract::class, 'car_id');
    }

    public function title(): string
    {
        return trim(implode(' ', array_filter([
            $this->make,
            $this->model,
            $this->year ? (string) $this->year : null,
        ])));
    }

    public function formattedPrice(): string
    {
        if ($this->price === null) {
            return 'цена по запросу';
        }

        return number_format((float) $this->price, 0, '.', ' ').' '.$this->currency;
    }

    public function spec(string $key, mixed $default = null): mixed
    {
        return data_get($this->specs ?? [], $key, $default);
    }

    /** Пробег в км из specs (поддерживает «42 000 km», 42000 и т.п.). */
    public function mileageKm(): ?int
    {
        $raw = $this->specs['mileage'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            return max(0, (int) $raw);
        }

        $digits = preg_replace('/\D/', '', (string) $raw);

        return $digits !== '' ? (int) $digits : null;
    }

    public function primaryPhotoUrl(): ?string
    {
        if ($this->relationLoaded('media')) {
            $media = $this->media->firstWhere('kind', 'gallery') ?? $this->media->first();
        } else {
            $media = $this->media()->where('kind', 'gallery')->orderBy('sort')->first()
                ?? $this->media()->orderBy('sort')->first();
        }

        return $media?->publicUrl();
    }

    public function techPassport(): ?CarMedia
    {
        if ($this->relationLoaded('media')) {
            return $this->media->firstWhere('kind', 'tech_passport');
        }

        return $this->media()->where('kind', 'tech_passport')->first();
    }

    public function plateRaw(): ?string
    {
        return $this->plateFromFleet();
    }

    public function plateFormatted(): ?string
    {
        $raw = $this->plateRaw();
        if (! $raw) {
            return null;
        }

        $clean = strtoupper(preg_replace('/[^A-ZА-ЯІЇЄҐ0-9]/ui', '', $raw) ?? '');
        // Latinize Ukrainian look-alikes for display consistency
        $map = ['А' => 'A', 'В' => 'B', 'Е' => 'E', 'І' => 'I', 'К' => 'K', 'М' => 'M', 'Н' => 'H', 'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'Х' => 'X'];
        $clean = strtr($clean, $map);

        if (preg_match('/^([A-Z]{2})(\d{4})([A-Z]{2})$/', $clean, $m)) {
            return $m[1].' '.$m[2].' '.$m[3];
        }

        return $clean;
    }

    public function plateCompact(): ?string
    {
        $formatted = $this->plateFormatted();

        return $formatted ? str_replace(' ', '', $formatted) : null;
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /** Available for new leads and new client assignments. */
    public function scopeAvailableForAssignment($query)
    {
        return $query
            ->where(function ($q): void {
                $q->where('fleet_status', self::FLEET_AT_BASE)
                    ->orWhereNull('fleet_status');
            })
            ->whereIn('status', ['published', 'draft'])
            ->whereDoesntHave('contracts', function ($q): void {
                $q->where('status', 'active')
                    ->whereHas('client');
            });
    }

    public function isAvailableForLeads(): bool
    {
        return ($this->fleet_status ?? self::FLEET_AT_BASE) === self::FLEET_AT_BASE
            && $this->status === 'published';
    }

    public function fleetStatusLabel(): string
    {
        $key = $this->fleet_status ?? self::FLEET_AT_BASE;

        return (string) (config('client_portal.fleet_statuses.'.$key) ?? $key);
    }

    public function catalogStatusLabel(): string
    {
        return (string) (config('cars.catalog_statuses.'.$this->status) ?? $this->status);
    }

    public function assignToFleet(string $mode): void
    {
        $fleet = $mode === 'buyout' ? self::FLEET_BUYOUT : self::FLEET_RENT;
        $this->update([
            'fleet_status' => $fleet,
            'status' => 'reserved',
        ]);
    }

    public function releaseToBase(): void
    {
        $this->update([
            'fleet_status' => self::FLEET_AT_BASE,
            'status' => $this->status === 'reserved' ? 'published' : $this->status,
        ]);
    }

    public function activeRentalClient(): ?RentalClient
    {
        $contract = RentalClientContract::query()
            ->where('car_id', $this->id)
            ->where('status', 'active')
            ->with('client.phones')
            ->latest('rent_start')
            ->first();

        return $contract?->client;
    }

    public function plateFromFleet(): ?string
    {
        $vehicle = RentalClientVehicle::query()
            ->where('car_id', $this->id)
            ->where('is_current', true)
            ->latest('id')
            ->first();

        return $vehicle?->plate_number
            ?? ($this->specs['plate_number'] ?? null);
    }
}
