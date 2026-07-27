<?php

namespace App\Services\Rental;

use App\Models\Car;
use App\Models\RentalClient;
use App\Models\RentalClientContract;
use App\Models\RentalClientMaintenance;
use App\Models\RentalClientPayment;
use App\Models\RentalClientVehicle;
use Carbon\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

class RentalClientOnboardingService
{
    public function __construct(
        private readonly RentBuyoutCalculator $calculator,
    ) {}

    /**
     * @param  array{
     *     car_id: int,
     *     mode?: string,
     *     first_payment?: float|int|string|null,
     *     term_years?: int|null,
     *     overpayment_rate?: float|null,
     *     period_payment?: float|int|string|null,
     *     term_months?: int|null,
     *     rent_start?: string|null,
     *     plate_number?: string|null,
     *     contract_number?: string|null,
     * }  $input
     * @return array{calculation: array<string, mixed>, contract: RentalClientContract, vehicle: RentalClientVehicle}
     */
    public function provision(RentalClient $client, array $input): array
    {
        $mode = ($input['mode'] ?? 'buyout') === 'rent' ? 'rent' : 'buyout';

        $car = Car::query()
            ->where('project_id', $client->project_id)
            ->availableForAssignment()
            ->findOrFail($input['car_id']);

        $start = isset($input['rent_start'])
            ? Carbon::parse($input['rent_start'])->startOfDay()
            : now()->startOfDay();

        $vehicle = $client->vehicles()->create([
            'car_id' => $car->id,
            'make' => $car->make,
            'model' => $car->model,
            'year' => $car->year,
            'plate_number' => $input['plate_number'] ?? null,
            'vin' => $car->vin,
            'mileage' => $car->mileageKm(),
            'is_current' => true,
        ]);

        if ($mode === 'rent') {
            $result = $this->provisionRent($client, $car, $vehicle, $input, $start);
        } else {
            $result = $this->provisionBuyout($client, $car, $vehicle, $input, $start);
        }

        $car->assignToFleet($mode);

        return $result;
    }

    /**
     * Привʼязати існуючого клієнта до авто з каталогу (чиста оренда).
     *
     * @param  array{
     *     car_id: int,
     *     contract_number?: string|null,
     *     rent_start: string,
     *     rent_end: string,
     *     period_cost: float|int|string,
     *     currency?: string,
     *     preset_key?: string|null,
     *     rent_type?: string|null,
     *     period_unit?: string|null,
     *     mileage_limit?: int|null,
     *     excess_mileage_rate?: float|null,
     *     deposit_amount?: float|null,
     *     auto_renew?: bool,
     *     renew_term?: int|null,
     *     notes?: string|null,
     *     plate_number?: string|null,
     * }  $input
     * @return array{calculation: array<string, mixed>, contract: RentalClientContract, vehicle: RentalClientVehicle}
     */
    public function bindCatalogRent(RentalClient $client, array $input): array
    {
        $car = Car::query()
            ->where('project_id', $client->project_id)
            ->availableForAssignment()
            ->findOrFail((int) $input['car_id']);

        $start = Carbon::parse($input['rent_start'])->startOfDay();
        $end = Carbon::parse($input['rent_end'])->startOfDay();
        if ($end->lt($start)) {
            throw new InvalidArgumentException('Дата закінчення не може бути раніше початку.');
        }

        $periodUnit = $input['period_unit'] ?? 'period_4w';
        $periodCost = (float) ($input['period_cost'] ?? 0);
        if ($periodCost <= 0) {
            throw new InvalidArgumentException('Вкажіть вартість оренди за період.');
        }

        $periodWeeks = match ($periodUnit) {
            'day' => 1,
            'week' => 1,
            'month' => 4,
            default => (int) config('rent_buyout.weeks_per_period', 4),
        };

        // Approximate number of billing periods between start and end
        $totalPeriods = max(1, match ($periodUnit) {
            'day' => $start->diffInDays($end) + 1,
            'week' => (int) ceil(($start->diffInDays($end) + 1) / 7),
            'month' => max(1, $start->diffInMonths($end) ?: 1),
            default => max(1, (int) ceil(($start->diffInDays($end) + 1) / (7 * $periodWeeks))),
        });

        $totalWeeks = match ($periodUnit) {
            'day' => $totalPeriods,
            'week' => $totalPeriods,
            'month' => $totalPeriods * 4,
            default => $totalPeriods * $periodWeeks,
        };

        $currency = strtoupper((string) ($input['currency'] ?? $car->currency ?? 'USD'));
        $weekly = $periodUnit === 'day'
            ? $periodCost
            : round($periodCost / max(1, $periodWeeks), 2);

        $client->vehicles()->where('is_current', true)->update(['is_current' => false]);

        $vehicle = $client->vehicles()->create([
            'car_id' => $car->id,
            'make' => $car->make,
            'model' => $car->model,
            'year' => $car->year,
            'plate_number' => $input['plate_number'] ?? $car->plateRaw(),
            'vin' => $car->vin,
            'mileage' => $car->mileageKm(),
            'is_current' => true,
        ]);

        $calculation = [
            'mode' => 'rent',
            'period_unit' => $periodUnit,
            'period_payment' => $periodCost,
            'weekly_payment' => $weekly,
            'weeks_per_period' => $periodWeeks,
            'total_periods' => $totalPeriods,
            'total_weeks' => $totalWeeks,
            'first_payment' => 0,
            'total_cost' => round($periodCost * $totalPeriods, 2),
            'currency' => $currency,
            'deposit_amount' => $input['deposit_amount'] ?? null,
            'mileage_limit' => $input['mileage_limit'] ?? null,
            'auto_renew' => (bool) ($input['auto_renew'] ?? false),
        ];

        $contract = $client->contracts()->create([
            'rental_client_vehicle_id' => $vehicle->id,
            'car_id' => $car->id,
            'contract_number' => $input['contract_number'] ?: $this->generateContractNumber($client),
            'rent_start' => $start->toDateString(),
            'rent_end' => $end->toDateString(),
            'monthly_amount' => $periodCost,
            'weekly_amount' => $weekly,
            'period_weeks' => $periodWeeks,
            'total_amount' => $calculation['total_cost'],
            'first_payment' => 0,
            'term_years' => max(1, (int) ceil($totalWeeks / 52)),
            'overpayment_rate' => null,
            'currency' => $currency,
            'buyout_option' => false,
            'preset_key' => $input['preset_key'] ?? null,
            'rent_type' => $input['rent_type'] ?? 'fixed',
            'period_unit' => $periodUnit,
            'mileage_limit' => $input['mileage_limit'] ?? null,
            'excess_mileage_rate' => $input['excess_mileage_rate'] ?? null,
            'deposit_amount' => $input['deposit_amount'] ?? null,
            'auto_renew' => (bool) ($input['auto_renew'] ?? false),
            'renew_term' => $input['renew_term'] ?? null,
            'status' => 'active',
            'calculation_snapshot' => $calculation,
            'notes' => $input['notes'] ?? 'Договір оренди з каталогу.',
        ]);

        $this->generatePeriodPayments($client, $calculation, $start, $contract);
        $this->generateMaintenanceSchedule($client, $vehicle, $start, $totalWeeks);
        $car->assignToFleet('rent');

        return [
            'calculation' => $calculation,
            'contract' => $contract,
            'vehicle' => $vehicle,
        ];
    }

    /**
     * Привʼязати клієнта до авто з каталогу (договір викупу).
     *
     * @param  array<string, mixed>  $input
     * @return array{calculation: array<string, mixed>, contract: RentalClientContract, vehicle: RentalClientVehicle}
     */
    public function bindCatalogBuyout(RentalClient $client, array $input): array
    {
        $car = Car::query()
            ->where('project_id', $client->project_id)
            ->availableForAssignment()
            ->findOrFail((int) $input['car_id']);

        $registeredAt = Carbon::parse($input['rent_start'] ?? now())->startOfDay();
        $firstPaymentDate = Carbon::parse($input['first_payment_date'] ?? $registeredAt)->startOfDay();

        $carCost = round((float) ($input['car_cost'] ?? $car->price), 2);
        $markup = round((float) ($input['markup'] ?? 0), 2);
        $extraExpenses = round((float) ($input['extra_expenses'] ?? 0), 2);
        $buyoutSum = round((float) ($input['buyout_sum'] ?? ($carCost + $markup + $extraExpenses)), 2);
        if ($buyoutSum <= 0) {
            $buyoutSum = round($carCost + $markup + $extraExpenses, 2);
        }

        $firstPayment = round((float) ($input['first_payment'] ?? 0), 2);
        $termYears = max(1, (int) ($input['term_years'] ?? config('rent_buyout.default_term_years', 3)));
        $ratePct = (float) ($input['overpayment_rate'] ?? (config('rent_buyout.default_overpayment_rate', 0.40) * 100));
        $overpaymentRate = $ratePct > 1 ? $ratePct / 100 : $ratePct;
        $currency = strtoupper((string) ($input['currency'] ?? $car->currency ?? 'UAH'));
        $paymentPeriod = $input['payment_period'] ?? 'monthly';

        $weeksPerPeriod = match ($paymentPeriod) {
            'weekly' => 1,
            'monthly' => 4,
            default => (int) config('rent_buyout.weeks_per_period', 4),
        };

        $calculation = $this->calculator->calculate([
            'car_price' => $buyoutSum,
            'first_payment' => $firstPayment,
            'term_years' => $termYears,
            'overpayment_rate' => $overpaymentRate,
            'weeks_per_period' => $weeksPerPeriod,
            'currency' => $currency,
        ]);

        // Для щомісячного графіка — рівні місячні періоди
        if ($paymentPeriod === 'monthly') {
            $totalPeriods = $termYears * 12;
            $amountToFinance = (float) $calculation['amount_to_finance'];
            $periodPayment = $totalPeriods > 0 ? round($amountToFinance / $totalPeriods, 2) : 0.0;
            $calculation['payment_period'] = 'monthly';
            $calculation['total_periods'] = $totalPeriods;
            $calculation['period_payment'] = $periodPayment;
            $calculation['weekly_payment'] = round($periodPayment / 4, 2);
            $calculation['weeks_per_period'] = 4;
            $calculation['total_weeks'] = $termYears * 52;
        } else {
            $calculation['payment_period'] = $paymentPeriod;
        }

        $principalPerPeriod = $calculation['total_periods'] > 0
            ? round(((float) $calculation['remainder']) / (int) $calculation['total_periods'], 2)
            : 0.0;
        $interestPerPeriod = round((float) $calculation['period_payment'] - $principalPerPeriod, 2);
        $calculation['principal_per_period'] = $principalPerPeriod;
        $calculation['interest_per_period'] = $interestPerPeriod;
        $calculation['car_cost'] = $carCost;
        $calculation['markup'] = $markup;
        $calculation['extra_expenses'] = $extraExpenses;
        $calculation['buyout_sum'] = $buyoutSum;

        $client->vehicles()->where('is_current', true)->update(['is_current' => false]);

        $vehicle = $client->vehicles()->create([
            'car_id' => $car->id,
            'make' => $car->make,
            'model' => $car->model,
            'year' => $car->year,
            'plate_number' => $input['plate_number'] ?? $car->plateRaw(),
            'vin' => $car->vin,
            'mileage' => $car->mileageKm(),
            'is_current' => true,
        ]);

        $rentEnd = $paymentPeriod === 'monthly'
            ? $registeredAt->copy()->addYears($termYears)
            : $registeredAt->copy()->addWeeks((int) $calculation['total_weeks']);

        $oneTimeCommission = (float) ($input['one_time_commission'] ?? 0);
        if ($oneTimeCommission > 1) {
            $oneTimeCommission /= 100;
        }
        $penaltyRate = (float) ($input['penalty_rate'] ?? 0);
        if ($penaltyRate > 1) {
            $penaltyRate /= 100;
        }

        $contract = $client->contracts()->create([
            'rental_client_vehicle_id' => $vehicle->id,
            'car_id' => $car->id,
            'contract_number' => $input['contract_number'] ?: $this->generateContractNumber($client),
            'rent_start' => $registeredAt->toDateString(),
            'rent_end' => $rentEnd->toDateString(),
            'first_payment_date' => $firstPaymentDate->toDateString(),
            'payment_day' => (int) ($input['payment_day'] ?? $firstPaymentDate->day),
            'monthly_amount' => $calculation['period_payment'],
            'weekly_amount' => $calculation['weekly_payment'],
            'period_weeks' => $calculation['weeks_per_period'],
            'total_amount' => $calculation['total_cost'],
            'buyout_sum' => $buyoutSum,
            'car_cost' => $carCost,
            'markup' => $markup,
            'extra_expenses' => $extraExpenses,
            'extra_expenses_note' => $input['extra_expenses_note'] ?? null,
            'first_payment' => $firstPayment,
            'term_years' => $termYears,
            'overpayment_rate' => $overpaymentRate,
            'one_time_commission' => $oneTimeCommission,
            'penalty_rate' => $penaltyRate,
            'penalty_after_days' => isset($input['penalty_after_days']) ? (int) $input['penalty_after_days'] : null,
            'currency' => $currency,
            'buyout_option' => true,
            'preset_key' => $input['preset_key'] ?? null,
            'payment_period' => $paymentPeriod,
            'period_unit' => $paymentPeriod === 'monthly' ? 'month' : ($paymentPeriod === 'weekly' ? 'week' : 'period_4w'),
            'interest_type' => $input['interest_type'] ?? 'full_buyout',
            'deposit_amount' => $input['deposit_amount'] ?? null,
            'deposit_currency' => strtoupper((string) ($input['deposit_currency'] ?? $currency)),
            'create_maintenance_deposit' => (bool) ($input['create_maintenance_deposit'] ?? false),
            'status' => 'active',
            'calculation_snapshot' => $calculation,
            'notes' => $input['notes'] ?? 'Договір викупу з каталогу.',
        ]);

        $this->generateBuyoutPayments($client, $contract, $calculation, $registeredAt, $paymentPeriod);

        if ($contract->create_maintenance_deposit && (float) $contract->deposit_amount > 0) {
            $client->payments()->create([
                'rental_client_contract_id' => $contract->id,
                'type' => 'to_balance',
                'amount' => $contract->deposit_amount,
                'currency' => $contract->deposit_currency ?: $currency,
                'due_date' => $registeredAt->toDateString(),
                'paid_at' => null,
                'status' => 'pending',
                'notes' => 'Початкове поповнення Балансу ТО',
            ]);
        }

        $this->generateMaintenanceSchedule($client, $vehicle, $registeredAt, (int) $calculation['total_weeks']);
        $car->assignToFleet('buyout');

        return [
            'calculation' => $calculation,
            'contract' => $contract,
            'vehicle' => $vehicle,
        ];
    }

    /**
     * @param  array<string, mixed>  $calculation
     */
    private function generateBuyoutPayments(
        RentalClient $client,
        RentalClientContract $contract,
        array $calculation,
        Carbon $start,
        string $paymentPeriod,
    ): void {
        $currency = strtoupper((string) ($calculation['currency'] ?? $contract->currency ?? 'UAH'));
        // Перший внесок обліковується окремими платежами type=down_payment (вкладка «Графік першого внеску»)

        $totalPeriods = (int) $calculation['total_periods'];
        $periodAmount = (float) $calculation['period_payment'];
        $principal = (float) ($calculation['principal_per_period'] ?? 0);
        $interest = (float) ($calculation['interest_per_period'] ?? 0);
        $weeksPerPeriod = max(1, (int) ($calculation['weeks_per_period'] ?? 4));

        for ($period = 1; $period <= $totalPeriods; $period++) {
            if ($paymentPeriod === 'monthly') {
                $periodStart = $start->copy()->addMonthsNoOverflow($period - 1);
                $periodEnd = $start->copy()->addMonthsNoOverflow($period)->subDay();
            } elseif ($paymentPeriod === 'weekly') {
                $periodStart = $start->copy()->addWeeks($period - 1);
                $periodEnd = $start->copy()->addWeeks($period)->subDay();
            } else {
                $startWeek = ($period - 1) * $weeksPerPeriod + 1;
                $endWeek = $period * $weeksPerPeriod;
                $periodStart = $start->copy()->addWeeks($startWeek - 1);
                $periodEnd = $start->copy()->addWeeks($endWeek)->subDay();
            }

            $client->payments()->create([
                'rental_client_contract_id' => $contract->id,
                'type' => 'rent',
                'amount' => $periodAmount,
                'principal_amount' => $principal,
                'interest_amount' => $interest,
                'currency' => $currency,
                'due_date' => $periodEnd->toDateString(),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'status' => 'pending',
                'week_number' => $period * $weeksPerPeriod,
                'period_index' => $period,
                'notes' => "Період викупу {$period}",
            ]);
        }
    }

    /**
     * Оновити умови активного договору викупу (без перегенерації всього графіка).
     *
     * @param  array<string, mixed>  $input
     */
    public function updateBuyoutTerms(RentalClientContract $contract, array $input): RentalClientContract
    {
        if (! $contract->isBuyout() || $contract->status !== 'active') {
            throw new InvalidArgumentException('Редагувати можна лише активний договір викупу.');
        }

        $ratePct = (float) ($input['overpayment_rate'] ?? $contract->ratePercent());
        $overpaymentRate = $ratePct > 1 ? $ratePct / 100 : $ratePct;

        $oneTime = (float) ($input['one_time_commission'] ?? (((float) $contract->one_time_commission) * 100));
        if ($oneTime > 1) {
            $oneTime /= 100;
        }
        $penalty = (float) ($input['penalty_rate'] ?? (((float) $contract->penalty_rate) * 100));
        if ($penalty > 1) {
            $penalty /= 100;
        }

        $periodAmount = isset($input['period_payment'])
            ? round((float) $input['period_payment'], 2)
            : (float) $contract->monthly_amount;

        $contract->update([
            'contract_number' => $input['contract_number'] ?? $contract->contract_number,
            'payment_day' => isset($input['payment_day']) ? (int) $input['payment_day'] : $contract->payment_day,
            'first_payment_date' => $input['first_payment_date'] ?? $contract->first_payment_date?->toDateString(),
            'buyout_sum' => isset($input['buyout_sum']) ? round((float) $input['buyout_sum'], 2) : $contract->buyout_sum,
            'first_payment' => isset($input['first_payment']) ? round((float) $input['first_payment'], 2) : $contract->first_payment,
            'markup' => isset($input['markup']) ? round((float) $input['markup'], 2) : $contract->markup,
            'extra_expenses' => isset($input['extra_expenses']) ? round((float) $input['extra_expenses'], 2) : $contract->extra_expenses,
            'extra_expenses_note' => $input['extra_expenses_note'] ?? $contract->extra_expenses_note,
            'overpayment_rate' => $overpaymentRate,
            'one_time_commission' => $oneTime,
            'penalty_rate' => $penalty,
            'penalty_after_days' => isset($input['penalty_after_days']) ? (int) $input['penalty_after_days'] : $contract->penalty_after_days,
            'interest_type' => $input['interest_type'] ?? $contract->interest_type,
            'deposit_amount' => isset($input['deposit_amount']) ? round((float) $input['deposit_amount'], 2) : $contract->deposit_amount,
            'deposit_currency' => isset($input['deposit_currency']) ? strtoupper((string) $input['deposit_currency']) : $contract->deposit_currency,
            'monthly_amount' => $periodAmount,
            'weekly_amount' => round($periodAmount / max(1, (int) ($contract->period_weeks ?: 4)), 2),
            'notes' => $input['notes'] ?? $contract->notes,
        ]);

        // Оновити суму лише в неоплачених періодах графіка
        if (isset($input['period_payment'])) {
            $contract->rentPayments()
                ->whereIn('status', ['pending', 'overdue'])
                ->update(['amount' => $periodAmount]);
        }

        return $contract->fresh();
    }

    /**
     * Пролонгація викупу: додати періоди в кінець графіка.
     */
    public function prolongBuyout(RentalClientContract $contract, int $extraYears = 1): RentalClientContract
    {
        if (! $contract->isBuyout() || $contract->status !== 'active') {
            throw new InvalidArgumentException('Пролонгація доступна лише для активного викупу.');
        }

        $extraYears = max(1, min(5, $extraYears));
        $paymentPeriod = $contract->payment_period ?: 'monthly';
        $periodAmount = (float) $contract->monthly_amount;
        $currency = strtoupper((string) ($contract->currency ?: 'UAH'));
        $client = $contract->client;
        if (! $client) {
            throw new InvalidArgumentException('У договору немає клієнта.');
        }

        $last = $contract->rentPayments()->orderByDesc('period_index')->first();
        $startIndex = (int) ($last?->period_index ?? 0);
        $cursor = $last?->period_end
            ? $last->period_end->copy()->addDay()
            : ($contract->rent_end?->copy()->addDay() ?? now()->startOfDay());

        $periodsToAdd = match ($paymentPeriod) {
            'weekly' => $extraYears * 52,
            'period_4w' => $extraYears * 13,
            default => $extraYears * 12,
        };

        $snapshot = $contract->calculation_snapshot ?? [];
        $principal = (float) ($snapshot['principal_per_period'] ?? 0);
        $interest = (float) ($snapshot['interest_per_period'] ?? max(0, $periodAmount - $principal));
        $weeksPerPeriod = max(1, (int) ($contract->period_weeks ?: 4));

        for ($i = 1; $i <= $periodsToAdd; $i++) {
            $periodIndex = $startIndex + $i;
            if ($paymentPeriod === 'monthly') {
                $periodStart = $cursor->copy()->addMonthsNoOverflow($i - 1);
                $periodEnd = $cursor->copy()->addMonthsNoOverflow($i)->subDay();
            } elseif ($paymentPeriod === 'weekly') {
                $periodStart = $cursor->copy()->addWeeks($i - 1);
                $periodEnd = $cursor->copy()->addWeeks($i)->subDay();
            } else {
                $periodStart = $cursor->copy()->addWeeks(($i - 1) * $weeksPerPeriod);
                $periodEnd = $cursor->copy()->addWeeks($i * $weeksPerPeriod)->subDay();
            }

            $client->payments()->create([
                'rental_client_contract_id' => $contract->id,
                'type' => 'rent',
                'amount' => $periodAmount,
                'principal_amount' => $principal,
                'interest_amount' => $interest,
                'currency' => $currency,
                'due_date' => $periodEnd->toDateString(),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'status' => 'pending',
                'week_number' => $periodIndex * $weeksPerPeriod,
                'period_index' => $periodIndex,
                'notes' => "Пролонгація · період {$periodIndex}",
            ]);
        }

        $newEnd = match ($paymentPeriod) {
            'weekly' => $cursor->copy()->addWeeks($periodsToAdd)->subDay(),
            'period_4w' => $cursor->copy()->addWeeks($periodsToAdd * $weeksPerPeriod)->subDay(),
            default => $cursor->copy()->addMonthsNoOverflow($periodsToAdd)->subDay(),
        };

        $contract->update([
            'rent_end' => $newEnd->toDateString(),
            'term_years' => (int) $contract->term_years + $extraYears,
            'renew_term' => ((int) ($contract->renew_term ?? 0)) + $extraYears,
            'notes' => trim(($contract->notes ? $contract->notes."\n" : '').'Пролонгація +'.$extraYears.' р. '.now()->format('d.m.Y H:i')),
        ]);

        return $contract->fresh(['rentPayments']);
    }

    /**
     * Розірвати договір оренди/викупу та повернути авто на базу.
     */
    public function terminate(RentalClientContract $contract, string $reason = 'cancelled'): RentalClientContract
    {
        if (! in_array($reason, ['cancelled', 'completed'], true)) {
            $reason = 'cancelled';
        }

        if ($contract->status !== 'active') {
            throw new InvalidArgumentException('Договір уже не активний.');
        }

        $contract->update([
            'status' => $reason,
            'rent_end' => now()->toDateString(),
            'notes' => trim(($contract->notes ? $contract->notes."\n" : '').'Розірвано '.now()->format('d.m.Y H:i').'. Авто відвʼязано.'),
        ]);

        $client = $contract->client;
        if ($client) {
            // Скасувати неоплачені платежі саме цього договору
            $contract->payments()
                ->whereIn('status', ['pending', 'overdue'])
                ->update(['status' => 'cancelled']);

            // Скасувати заплановані ТО по цьому авто
            if ($contract->rental_client_vehicle_id) {
                $client->maintenances()
                    ->where('rental_client_vehicle_id', $contract->rental_client_vehicle_id)
                    ->whereIn('status', ['planned', 'scheduled'])
                    ->update(['status' => 'cancelled']);
            }
        }

        $vehicle = $contract->vehicle;
        if ($vehicle && $vehicle->is_current) {
            $vehicle->update(['is_current' => false]);
        }

        $car = $contract->car_id
            ? Car::query()->find($contract->car_id)
            : ($vehicle?->car_id ? Car::query()->find($vehicle->car_id) : null);

        if ($car) {
            // Повернути на базу лише якщо немає інших активних договорів на це авто
            $stillActive = RentalClientContract::query()
                ->where('car_id', $car->id)
                ->where('status', 'active')
                ->where('id', '!=', $contract->id)
                ->exists();

            if (! $stillActive) {
                $car->releaseToBase();
            }
        }

        return $contract->fresh(['vehicle', 'car']);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{calculation: array<string, mixed>, contract: RentalClientContract, vehicle: RentalClientVehicle}
     */
    private function provisionBuyout(
        RentalClient $client,
        Car $car,
        RentalClientVehicle $vehicle,
        array $input,
        Carbon $start,
    ): array {
        $calculation = $this->calculator->calculate([
            'car_price' => (float) $car->price,
            'first_payment' => $input['first_payment'] ?? 0,
            'term_years' => $input['term_years'] ?? config('rent_buyout.default_term_years', 3),
            'overpayment_rate' => $input['overpayment_rate'] ?? null,
            'currency' => $car->currency ?? config('rent_buyout.currency', 'USD'),
        ]);

        $rentEnd = $start->copy()->addWeeks((int) $calculation['total_weeks']);

        $contract = $client->contracts()->create([
            'rental_client_vehicle_id' => $vehicle->id,
            'car_id' => $car->id,
            'contract_number' => $input['contract_number'] ?? $this->generateContractNumber($client),
            'rent_start' => $start->toDateString(),
            'rent_end' => $rentEnd->toDateString(),
            'monthly_amount' => $calculation['period_payment'],
            'weekly_amount' => $calculation['weekly_payment'],
            'period_weeks' => $calculation['weeks_per_period'],
            'total_amount' => $calculation['total_cost'],
            'first_payment' => $calculation['first_payment'],
            'term_years' => $calculation['term_years'],
            'overpayment_rate' => $calculation['overpayment_rate'],
            'currency' => $calculation['currency'],
            'buyout_option' => true,
            'status' => 'active',
            'calculation_snapshot' => $calculation,
            'notes' => 'Створено з калькулятора оренди з викупом.',
        ]);

        $this->generatePeriodPayments($client, $calculation, $start, $contract);
        $this->generateMaintenanceSchedule($client, $vehicle, $start, (int) $calculation['total_weeks']);

        return [
            'calculation' => $calculation,
            'contract' => $contract,
            'vehicle' => $vehicle,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{calculation: array<string, mixed>, contract: RentalClientContract, vehicle: RentalClientVehicle}
     */
    private function provisionRent(
        RentalClient $client,
        Car $car,
        RentalClientVehicle $vehicle,
        array $input,
        Carbon $start,
    ): array {
        $periodPayment = (float) ($input['period_payment'] ?? 0);
        if ($periodPayment <= 0) {
            throw new InvalidArgumentException('Для оренди потрібна сума платежу.');
        }

        $termMonths = max(1, (int) ($input['term_months'] ?? 12));
        $weeksPerPeriod = (int) config('rent_buyout.weeks_per_period', 4);
        // ~1 period per month (4 weeks)
        $totalPeriods = $termMonths;
        $totalWeeks = $totalPeriods * $weeksPerPeriod;
        $currency = $car->currency ?? 'USD';
        $weekly = round($periodPayment / $weeksPerPeriod, 2);
        $total = round($periodPayment * $totalPeriods, 2);

        $calculation = [
            'mode' => 'rent',
            'period_payment' => $periodPayment,
            'weekly_payment' => $weekly,
            'weeks_per_period' => $weeksPerPeriod,
            'total_periods' => $totalPeriods,
            'total_weeks' => $totalWeeks,
            'first_payment' => 0,
            'total_cost' => $total,
            'currency' => $currency,
            'term_months' => $termMonths,
        ];

        $rentEnd = $start->copy()->addWeeks($totalWeeks);

        $contract = $client->contracts()->create([
            'rental_client_vehicle_id' => $vehicle->id,
            'car_id' => $car->id,
            'contract_number' => $input['contract_number'] ?? $this->generateContractNumber($client),
            'rent_start' => $start->toDateString(),
            'rent_end' => $rentEnd->toDateString(),
            'monthly_amount' => $periodPayment,
            'weekly_amount' => $weekly,
            'period_weeks' => $weeksPerPeriod,
            'total_amount' => $total,
            'first_payment' => 0,
            'term_years' => max(1, (int) ceil($termMonths / 12)),
            'overpayment_rate' => null,
            'currency' => $currency,
            'buyout_option' => false,
            'status' => 'active',
            'calculation_snapshot' => $calculation,
            'notes' => 'Створено як чиста оренда (без викупу).',
        ]);

        $this->generatePeriodPayments($client, $calculation, $start, $contract);
        $this->generateMaintenanceSchedule($client, $vehicle, $start, $totalWeeks);

        return [
            'calculation' => $calculation,
            'contract' => $contract,
            'vehicle' => $vehicle,
        ];
    }

    /** @param  array<string, mixed>  $calculation */
    private function generatePeriodPayments(
        RentalClient $client,
        array $calculation,
        Carbon $start,
        ?RentalClientContract $contract = null,
    ): void {
        $totalWeeks = (int) $calculation['total_weeks'];
        $weeksPerPeriod = max(1, (int) ($calculation['weeks_per_period'] ?? 1));
        $totalPeriods = (int) $calculation['total_periods'];
        $periodAmount = (float) $calculation['period_payment'];
        $weeklyAmount = (float) $calculation['weekly_payment'];
        $currency = strtoupper((string) ($calculation['currency'] ?? $contract?->currency ?? 'UAH'));
        $periodUnit = $calculation['period_unit'] ?? $contract?->period_unit ?? 'period_4w';

        if (($calculation['first_payment'] ?? 0) > 0) {
            $client->payments()->create([
                'rental_client_contract_id' => $contract?->id,
                'type' => 'rent',
                'amount' => $calculation['first_payment'],
                'currency' => $currency,
                'due_date' => $start->toDateString(),
                'period_start' => $start->toDateString(),
                'period_end' => $start->toDateString(),
                'status' => 'pending',
                'week_number' => 0,
                'period_index' => 0,
                'notes' => 'Перший внесок',
            ]);
        }

        for ($period = 1; $period <= $totalPeriods; $period++) {
            $startWeek = ($period - 1) * $weeksPerPeriod + 1;
            $endWeek = min($period * $weeksPerPeriod, $totalWeeks);
            $weeksInPeriod = $endWeek - $startWeek + 1;
            $amount = $weeksInPeriod === $weeksPerPeriod
                ? $periodAmount
                : round($weeklyAmount * $weeksInPeriod, 2);

            [$periodStart, $periodEnd] = match ($periodUnit) {
                'day' => [
                    $start->copy()->addDays($period - 1),
                    $start->copy()->addDays($period - 1),
                ],
                'week' => [
                    $start->copy()->addWeeks($period - 1),
                    $start->copy()->addWeeks($period)->subDay(),
                ],
                'month' => [
                    $start->copy()->addMonthsNoOverflow($period - 1),
                    $start->copy()->addMonthsNoOverflow($period)->subDay(),
                ],
                default => [
                    $start->copy()->addWeeks($startWeek - 1),
                    $start->copy()->addWeeks($endWeek)->subDay(),
                ],
            };

            $client->payments()->create([
                'rental_client_contract_id' => $contract?->id,
                'type' => 'rent',
                'amount' => $amount,
                'currency' => $currency,
                'due_date' => $periodEnd->toDateString(),
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'status' => 'pending',
                'week_number' => $endWeek,
                'period_index' => $period,
                'notes' => "Період {$period} (тиж. {$startWeek}–{$endWeek})",
            ]);
        }
    }

    private function generateMaintenanceSchedule(
        RentalClient $client,
        RentalClientVehicle $vehicle,
        Carbon $start,
        int $totalWeeks,
    ): void {
        $serviceEvery = (int) config('rent_buyout.maintenance.service_interval_weeks', 48);
        $oilEvery = (int) config('rent_buyout.maintenance.oil_change_interval_weeks', 16);

        for ($week = $serviceEvery; $week <= $totalWeeks; $week += $serviceEvery) {
            $client->maintenances()->create([
                'rental_client_vehicle_id' => $vehicle->id,
                'type' => 'service',
                'title' => 'Планове ТО',
                'scheduled_at' => $start->copy()->addWeeks($week)->toDateString(),
                'status' => 'planned',
                'notes' => "Автоматично: тиждень {$week}",
            ]);
        }

        for ($week = $oilEvery; $week <= $totalWeeks; $week += $oilEvery) {
            $client->maintenances()->create([
                'rental_client_vehicle_id' => $vehicle->id,
                'type' => 'oil_change',
                'title' => 'Заміна оливи',
                'scheduled_at' => $start->copy()->addWeeks($week)->toDateString(),
                'status' => 'planned',
                'notes' => "Автоматично: тиждень {$week}",
            ]);
        }
    }

    private function generateContractNumber(RentalClient $client): string
    {
        return 'PK-'.now()->format('Y').'-'.str_pad((string) $client->id, 4, '0', STR_PAD_LEFT).'-'.Str::upper(Str::random(3));
    }
}
