<?php

namespace App\Http\Controllers\Admin\ClientPortal;

use App\Http\Controllers\Admin\ClientPortal\Concerns\NotifiesRentalClient;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Project;
use App\Models\RentalClient;
use App\Models\RentalClientContract;
use App\Models\RentalClientMaintenance;
use App\Models\RentalClientPayment;
use App\Services\Rental\FleetConsistencyService;
use App\Services\Rental\RentalClientOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RentalBuyoutContractController extends Controller
{
    use NotifiesRentalClient;

    public function __construct(
        private readonly RentalClientOnboardingService $onboarding,
        private readonly FleetConsistencyService $fleet,
    ) {}

    public function index(Request $request): View
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $filter = (string) $request->query('filter', '');

        $query = RentalClientContract::query()
            ->buyoutOnly()
            ->whereHas('client', fn ($q) => $q->where('project_id', $project->id))
            ->with(['client.phones', 'vehicle', 'car', 'rentPayments', 'downPayments'])
            ->latest('id');

        if ($status !== '' && array_key_exists($status, config('client_portal.contract_statuses', []))) {
            $query->where('status', $status);
        }

        if ($filter === 'active') {
            $query->where('status', 'active');
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(contract_number) LIKE ?', ['%'.$needle.'%'])
                    ->orWhereHas('vehicle', fn ($v) => $v->whereRaw('LOWER(COALESCE(plate_number, "")) LIKE ?', ['%'.$needle.'%']))
                    ->orWhereHas('client', function ($c) use ($needle) {
                        $c->whereRaw('LOWER(COALESCE(full_name, "")) LIKE ?', ['%'.$needle.'%'])
                            ->orWhereRaw('LOWER(COALESCE(last_name, "")) LIKE ?', ['%'.$needle.'%'])
                            ->orWhereRaw('LOWER(COALESCE(first_name, "")) LIKE ?', ['%'.$needle.'%'])
                            ->orWhereHas('phones', fn ($p) => $p->whereRaw('LOWER(phone) LIKE ?', ['%'.$needle.'%']));
                    });
            });
        }

        return view('admin.client.contracts.buyout-index', [
            'contracts' => $query->paginate(25)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'filter' => $filter,
            'statuses' => config('client_portal.contract_statuses', []),
        ]);
    }

    public function create(Request $request): View
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');
        $this->fleet->repair();

        $clients = RentalClient::query()
            ->where('project_id', $project->id)
            ->whereIn('status', ['active', 'paused'])
            ->with('phones')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('full_name')
            ->get();

        $cars = Car::query()
            ->where('project_id', $project->id)
            ->availableForAssignment()
            ->orderBy('make')
            ->orderBy('model')
            ->get();

        return view('admin.client.contracts.create-buyout', [
            'clients' => $clients,
            'cars' => $cars,
            'presets' => config('client_portal.buyout_presets', []),
            'paymentPeriods' => config('client_portal.buyout_payment_periods', []),
            'termYears' => config('client_portal.buyout_term_years', []),
            'interestTypes' => config('client_portal.buyout_interest_types', []),
            'yesNo' => config('client_portal.yes_no', ['1' => 'Так', '0' => 'Ні']),
            'currencies' => config('cars.purchase_currencies', ['UAH' => 'UAH', 'USD' => 'USD', 'EUR' => 'EUR']),
            'selectedClientId' => $request->integer('client_id') ?: null,
            'selectedCarId' => $request->integer('car_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        $data = $request->validate([
            'rental_client_id' => ['required', 'exists:rental_clients,id'],
            'car_id' => ['required', 'exists:cars,id'],
            'preset_key' => ['nullable', 'string', 'max:40'],
            'contract_number' => ['nullable', 'string', 'max:60'],
            'rent_start' => ['required', 'date'],
            'first_payment_date' => ['required', 'date'],
            'buyout_sum' => ['nullable', 'numeric', 'min:0'],
            'first_payment' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:3'],
            'car_cost' => ['nullable', 'numeric', 'min:0'],
            'markup' => ['nullable', 'numeric', 'min:0'],
            'extra_expenses' => ['nullable', 'numeric', 'min:0'],
            'extra_expenses_note' => ['nullable', 'string', 'max:500'],
            'payment_period' => ['required', 'in:monthly,period_4w,weekly'],
            'term_years' => ['required', 'integer', 'min:1', 'max:15'],
            'interest_type' => ['required', 'in:full_buyout,remainder'],
            'overpayment_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'one_time_commission' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penalty_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penalty_after_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_currency' => ['nullable', 'string', 'max:3'],
            'create_maintenance_deposit' => ['required', 'boolean'],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
        ]);

        $client = RentalClient::query()
            ->where('project_id', $project->id)
            ->findOrFail((int) $data['rental_client_id']);

        try {
            $result = $this->onboarding->bindCatalogBuyout($client, [
                ...$data,
                'create_maintenance_deposit' => $request->boolean('create_maintenance_deposit'),
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $contract = $result['contract'];
        $this->notifyClient($client, 'contract.created', [], $contract);

        return redirect()
            ->route('admin.client.contracts.buyout.show', $contract)
            ->with('success', 'Договір викупу створено.');
    }

    public function show(Request $request, RentalClientContract $contract): View
    {
        $this->ensureBuyoutContract($request, $contract);

        $tab = (string) $request->query('tab', 'schedule');
        if (! in_array($tab, ['schedule', 'down_payment', 'deposit', 'maintenance'], true)) {
            $tab = 'schedule';
        }

        $contract->load([
            'client.phones',
            'client.media',
            'vehicle.catalogCar',
            'car.media',
            'rentPayments',
            'downPayments',
            'depositPayments',
            'toBalancePayments',
            'toSpendPayments',
        ]);

        $maintenances = collect();
        if ($contract->rental_client_vehicle_id && $contract->client) {
            $maintenances = $contract->client->maintenances()
                ->where('rental_client_vehicle_id', $contract->rental_client_vehicle_id)
                ->orderByDesc('scheduled_at')
                ->orderByDesc('id')
                ->get();
        }

        $schedule = $contract->rentPayments
            ->sortBy(fn (RentalClientPayment $p) => $p->period_start?->timestamp ?? $p->due_date?->timestamp ?? 0)
            ->values();

        $showAll = $request->boolean('all_periods');
        $visibleSchedule = $showAll ? $schedule : $schedule->take(6);
        $currentPeriod = $contract->currentRentPeriod();

        $toMovements = $contract->toBalancePayments
            ->concat($contract->toSpendPayments)
            ->sortByDesc(fn ($p) => $p->paid_at?->timestamp ?? $p->due_date?->timestamp ?? $p->created_at?->timestamp ?? 0)
            ->values();

        return view('admin.client.contracts.buyout-show', [
            'contract' => $contract,
            'client' => $contract->client,
            'tab' => $tab,
            'schedule' => $schedule,
            'visibleSchedule' => $visibleSchedule,
            'showAllPeriods' => $showAll,
            'currentPeriod' => $currentPeriod,
            'downPayments' => $contract->downPayments->sortByDesc(fn ($p) => $p->paid_at?->timestamp ?? $p->created_at?->timestamp ?? 0),
            'maintenances' => $maintenances,
            'toMovements' => $toMovements,
            'maintenanceTypes' => config('client_portal.maintenance_types', []),
            'maintenanceStatuses' => config('client_portal.maintenance_statuses', []),
            'currencies' => config('cars.purchase_currencies', ['UAH' => 'UAH', 'USD' => 'USD', 'EUR' => 'EUR']),
        ]);
    }

    public function storeSchedulePayment(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);

        $data = $request->validate([
            'payment_id' => ['nullable', 'exists:rental_client_payments,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $payment = ! empty($data['payment_id'])
            ? $contract->rentPayments()->whereKey((int) $data['payment_id'])->firstOrFail()
            : $contract->currentRentPeriod();

        if (! $payment) {
            return back()->with('error', 'Немає періоду для оплати.');
        }

        $payment->update([
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'status' => 'paid',
            'paid_at' => $data['paid_at'],
            'notes' => $data['notes'] ?? $payment->notes,
        ]);

        $this->notifyClient($contract->client, 'payment.updated', [], $payment->fresh(), [
            'event_date' => $payment->fresh()->paid_at?->toDateString() ?? now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'schedule'])
            ->with('success', 'Платіж викупу підтверджено.');
    }

    public function storeDownPayment(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $payment = $contract->client->payments()->create([
            'rental_client_contract_id' => $contract->id,
            'type' => 'down_payment',
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'due_date' => now()->toDateString(),
            'paid_at' => $data['paid_at'],
            'status' => 'paid',
            'notes' => $data['notes'] ?? null,
        ]);

        $this->notifyClient($contract->client, 'payment.created', [], $payment, [
            'event_date' => $payment->paid_at?->toDateString() ?? now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'down_payment'])
            ->with('success', 'Платіж першого внеску додано.');
    }

    public function destroyDownPayment(Request $request, RentalClientContract $contract, RentalClientPayment $payment): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);
        if ((int) $payment->rental_client_contract_id !== (int) $contract->id || $payment->type !== 'down_payment') {
            abort(404);
        }
        $payment->delete();

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'down_payment'])
            ->with('success', 'Платіж першого внеску видалено.');
    }

    public function edit(Request $request, RentalClientContract $contract): View
    {
        $this->ensureBuyoutContract($request, $contract);
        $contract->load(['client.phones', 'car', 'vehicle']);

        return view('admin.client.contracts.edit-buyout', [
            'contract' => $contract,
            'client' => $contract->client,
            'interestTypes' => config('client_portal.buyout_interest_types', []),
            'currencies' => config('cars.purchase_currencies', ['UAH' => 'UAH', 'USD' => 'USD', 'EUR' => 'EUR']),
        ]);
    }

    public function update(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);

        $data = $request->validate([
            'contract_number' => ['nullable', 'string', 'max:60'],
            'payment_day' => ['nullable', 'integer', 'min:1', 'max:28'],
            'first_payment_date' => ['nullable', 'date'],
            'buyout_sum' => ['nullable', 'numeric', 'min:0'],
            'first_payment' => ['nullable', 'numeric', 'min:0'],
            'markup' => ['nullable', 'numeric', 'min:0'],
            'extra_expenses' => ['nullable', 'numeric', 'min:0'],
            'extra_expenses_note' => ['nullable', 'string', 'max:500'],
            'overpayment_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'one_time_commission' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penalty_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'penalty_after_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'interest_type' => ['nullable', 'in:full_buyout,remainder'],
            'period_payment' => ['required', 'numeric', 'min:0.01'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_currency' => ['nullable', 'string', 'max:3'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $this->onboarding->updateBuyoutTerms($contract, $data);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->notifyClient($contract->client?->fresh(), 'contract.updated', [], $contract->fresh());

        return redirect()
            ->route('admin.client.contracts.buyout.show', $contract)
            ->with('success', 'Умови викупу оновлено.');
    }

    public function prolong(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);

        $data = $request->validate([
            'extra_years' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        try {
            $this->onboarding->prolongBuyout($contract, (int) $data['extra_years']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifyClient($contract->client?->fresh(), 'contract.updated', [], $contract->fresh());

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'schedule', 'all_periods' => 1])
            ->with('success', 'Викуп пролонговано на '.(int) $data['extra_years'].' р.');
    }

    public function storeToBalance(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $contract->create_maintenance_deposit) {
            $contract->update(['create_maintenance_deposit' => true]);
        }

        $payment = $contract->client->payments()->create([
            'rental_client_contract_id' => $contract->id,
            'type' => 'to_balance',
            'amount' => $data['amount'],
            'currency' => strtoupper($data['currency']),
            'due_date' => now()->toDateString(),
            'paid_at' => $data['paid_at'],
            'status' => 'paid',
            'notes' => $data['notes'] ?? 'Поповнення Балансу ТО',
        ]);

        $this->notifyClient($contract->client, 'payment.created', [], $payment, [
            'event_date' => $payment->paid_at?->toDateString() ?? now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'maintenance'])
            ->with('success', 'Баланс ТО поповнено.');
    }

    public function confirmToBalance(Request $request, RentalClientContract $contract, RentalClientPayment $payment): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);
        if ((int) $payment->rental_client_contract_id !== (int) $contract->id || $payment->type !== 'to_balance') {
            abort(404);
        }

        $payment->update([
            'status' => 'paid',
            'paid_at' => $request->input('paid_at') ?: now(),
        ]);

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'maintenance'])
            ->with('success', 'Поповнення Балансу ТО підтверджено.');
    }

    public function destroyToBalance(Request $request, RentalClientContract $contract, RentalClientPayment $payment): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);
        if ((int) $payment->rental_client_contract_id !== (int) $contract->id
            || ! in_array($payment->type, ['to_balance', 'to_spend'], true)) {
            abort(404);
        }
        $payment->delete();

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'maintenance'])
            ->with('success', 'Запис Балансу ТО видалено.');
    }

    public function storeMaintenance(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);

        $data = $request->validate([
            'type' => ['required', 'in:service,oil_change,inspection,other'],
            'title' => ['required', 'string', 'max:160'],
            'scheduled_at' => ['nullable', 'date'],
            'mileage_at' => ['nullable', 'integer', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'in:planned,scheduled,completed,cancelled'],
        ]);

        $maintenance = $contract->client->maintenances()->create([
            ...$data,
            'rental_client_vehicle_id' => $contract->rental_client_vehicle_id,
            'status' => $data['status'] ?? 'planned',
        ]);

        $this->notifyClient($contract->client, 'maintenance.created', [], $maintenance, [
            'event_date' => $maintenance->scheduled_at?->toDateString() ?? now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'maintenance'])
            ->with('success', 'Запис ТО додано.');
    }

    public function completeMaintenance(Request $request, RentalClientContract $contract, RentalClientMaintenance $maintenance): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);
        $this->ensureContractMaintenance($contract, $maintenance);

        $data = $request->validate([
            'cost' => ['required', 'numeric', 'min:0'],
            'completed_at' => ['required', 'date'],
            'charge_balance' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $cost = round((float) $data['cost'], 2);
        $charge = $request->boolean('charge_balance');

        if ($charge && $cost > 0) {
            $remaining = $contract->toBalanceRemaining();
            if ($cost > $remaining + 0.001) {
                return back()->withInput()->with('error', 'Недостатньо коштів на Балансі ТО. Доступно: '.$contract->money($remaining));
            }

            $contract->client->payments()->create([
                'rental_client_contract_id' => $contract->id,
                'type' => 'to_spend',
                'amount' => $cost,
                'currency' => strtoupper((string) ($contract->deposit_currency ?: $contract->currency ?: 'UAH')),
                'due_date' => now()->toDateString(),
                'paid_at' => $data['completed_at'],
                'status' => 'paid',
                'notes' => 'Списання за ТО: '.$maintenance->title.($data['notes'] ? ' · '.$data['notes'] : ''),
            ]);
        }

        $maintenance->update([
            'status' => 'completed',
            'completed_at' => $data['completed_at'],
            'cost' => $cost,
            'notes' => $data['notes'] ?? $maintenance->notes,
        ]);

        $this->notifyClient($contract->client, 'maintenance.updated', [], $maintenance->fresh(), [
            'event_date' => $maintenance->fresh()->completed_at?->toDateString() ?? now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'maintenance'])
            ->with('success', $charge && $cost > 0
                ? 'ТО виконано, з Балансу ТО списано '.$contract->money($cost).'.'
                : 'ТО позначено виконаним.');
    }

    public function destroyMaintenance(Request $request, RentalClientContract $contract, RentalClientMaintenance $maintenance): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);
        $this->ensureContractMaintenance($contract, $maintenance);
        $maintenance->delete();

        return redirect()
            ->route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'maintenance'])
            ->with('success', 'Запис ТО видалено.');
    }

    public function terminate(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureBuyoutContract($request, $contract);
        $reason = $request->input('reason') === 'completed' ? 'completed' : 'cancelled';

        try {
            $this->onboarding->terminate($contract, $reason);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifyClient($contract->client?->fresh(), 'contract.updated', [], $contract->fresh());

        return redirect()
            ->route('admin.client.contracts.buyout.index')
            ->with('success', $reason === 'completed' ? 'Викуп завершено.' : 'Договір викупу скасовано.');
    }

    private function ensureBuyoutContract(Request $request, RentalClientContract $contract): void
    {
        $contract->loadMissing('client');
        /** @var Project $project */
        $project = $request->attributes->get('project');
        if (! $contract->client || $contract->client->project_id !== $project->id || ! $contract->isBuyout()) {
            abort(404);
        }
    }

    private function ensureContractMaintenance(RentalClientContract $contract, RentalClientMaintenance $maintenance): void
    {
        if ((int) $maintenance->rental_client_id !== (int) $contract->rental_client_id) {
            abort(404);
        }
        if ($contract->rental_client_vehicle_id
            && (int) $maintenance->rental_client_vehicle_id !== (int) $contract->rental_client_vehicle_id) {
            abort(404);
        }
    }
}
