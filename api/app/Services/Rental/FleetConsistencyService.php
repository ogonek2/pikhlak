<?php

namespace App\Services\Rental;

use App\Models\Car;
use App\Models\RentalClient;
use App\Models\RentalClientContract;
use App\Models\RentalClientVehicle;
use Illuminate\Support\Facades\DB;

class FleetConsistencyService
{
    public function __construct(
        private readonly RentalClientOnboardingService $onboarding,
    ) {}

    /**
     * Скасовує «висячі» активні договори (клієнт видалений / відсутній)
     * і повертає авто на базу, якщо живих активних договорів більше немає.
     *
     * @return array{terminated_contracts: int, released_cars: int, messages: list<string>}
     */
    public function repair(): array
    {
        $terminated = 0;
        $released = 0;
        $messages = [];

        DB::transaction(function () use (&$terminated, &$released, &$messages): void {
            $orphanContracts = RentalClientContract::query()
                ->where('status', 'active')
                ->where(function ($q): void {
                    $q->whereDoesntHave('client')
                        ->orWhereHas('client', fn ($cq) => $cq->onlyTrashed());
                })
                ->with(['vehicle'])
                ->get();

            // Soft-deleted clients: whereHas with default scope excludes them,
            // so also find contracts whose client_id points to trashed clients.
            $trashedClientIds = RentalClient::onlyTrashed()->pluck('id');
            $extra = RentalClientContract::query()
                ->where('status', 'active')
                ->whereIn('rental_client_id', $trashedClientIds)
                ->with(['vehicle'])
                ->get();

            $orphans = $orphanContracts->merge($extra)->unique('id');

            foreach ($orphans as $contract) {
                $this->forceCancelContract($contract);
                $terminated++;
                $messages[] = "Договір #{$contract->id} ({$contract->contract_number}) скасовано — клієнт видалений.";
            }

            // Cars stuck in rent/buyout without a living active contract
            $stuckCars = Car::query()
                ->whereIn('fleet_status', [Car::FLEET_RENT, Car::FLEET_BUYOUT])
                ->get();

            foreach ($stuckCars as $car) {
                $aliveActive = RentalClientContract::query()
                    ->where('car_id', $car->id)
                    ->where('status', 'active')
                    ->whereHas('client') // excludes missing + soft-deleted
                    ->exists();

                if (! $aliveActive) {
                    // Cancel any leftover "active" without living client
                    RentalClientContract::query()
                        ->where('car_id', $car->id)
                        ->where('status', 'active')
                        ->each(function (RentalClientContract $c) use (&$terminated, &$messages): void {
                            $this->forceCancelContract($c);
                            $terminated++;
                            $messages[] = "Договір #{$c->id} скасовано (авто #{$c->car_id} без живого клієнта).";
                        });

                    RentalClientVehicle::query()
                        ->where('car_id', $car->id)
                        ->where('is_current', true)
                        ->update(['is_current' => false]);

                    $car->releaseToBase();
                    $released++;
                    $messages[] = "Авто #{$car->id} {$car->make} {$car->model} повернуто на базу.";
                }
            }
        });

        return [
            'terminated_contracts' => $terminated,
            'released_cars' => $released,
            'messages' => $messages,
        ];
    }

    public function releaseCar(Car $car): array
    {
        $messages = [];
        $terminated = 0;

        DB::transaction(function () use ($car, &$messages, &$terminated): void {
            $contracts = RentalClientContract::query()
                ->where('car_id', $car->id)
                ->where('status', 'active')
                ->get();

            foreach ($contracts as $contract) {
                $client = RentalClient::withTrashed()->find($contract->rental_client_id);
                if ($client && ! $client->trashed()) {
                    $this->onboarding->terminate($contract, 'cancelled');
                } else {
                    $this->forceCancelContract($contract);
                }
                $terminated++;
                $messages[] = "Договір #{$contract->id} розірвано.";
            }

            RentalClientVehicle::query()
                ->where('car_id', $car->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $car->releaseToBase();
            $messages[] = "Авто {$car->make} {$car->model} на базі.";
        });

        return [
            'terminated_contracts' => $terminated,
            'released_cars' => 1,
            'messages' => $messages,
        ];
    }

    /**
     * Перед soft-delete клієнта — закрити його активні договори і звільнити авто.
     */
    public function releaseClientContracts(RentalClient $client): int
    {
        $count = 0;
        $contracts = RentalClientContract::query()
            ->where('rental_client_id', $client->id)
            ->where('status', 'active')
            ->get();

        foreach ($contracts as $contract) {
            try {
                $this->onboarding->terminate($contract, 'cancelled');
            } catch (\InvalidArgumentException) {
                $this->forceCancelContract($contract);
            }
            $count++;
        }

        return $count;
    }

    private function forceCancelContract(RentalClientContract $contract): void
    {
        $contract->update([
            'status' => 'cancelled',
            'rent_end' => now()->toDateString(),
            'notes' => trim(($contract->notes ? $contract->notes."\n" : '').'Авто-ремонт флота: клієнт відсутній/видалений '.now()->format('d.m.Y H:i')),
        ]);

        if ($contract->rental_client_vehicle_id) {
            RentalClientVehicle::query()
                ->where('id', $contract->rental_client_vehicle_id)
                ->update(['is_current' => false]);
        }

        if ($contract->rental_client_id) {
            \App\Models\RentalClientPayment::query()
                ->where('rental_client_id', $contract->rental_client_id)
                ->whereIn('status', ['pending', 'overdue'])
                ->update(['status' => 'cancelled']);
        }
    }
}
