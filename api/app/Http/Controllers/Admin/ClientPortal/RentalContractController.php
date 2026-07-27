<?php

namespace App\Http\Controllers\Admin\ClientPortal;

use App\Http\Controllers\Admin\ClientPortal\Concerns\NotifiesRentalClient;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Project;
use App\Models\RentalClient;
use App\Models\RentalClientContract;
use App\Models\RentalClientPayment;
use App\Services\Rental\FleetConsistencyService;
use App\Services\Rental\RentalClientOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RentalContractController extends Controller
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
            ->rentOnly()
            ->whereHas('client', fn ($q) => $q->where('project_id', $project->id))
            ->with([
                'client.phones',
                'vehicle',
                'car',
                'rentPayments',
            ])
            ->latest('id');

        if ($status !== '' && array_key_exists($status, config('client_portal.contract_statuses', []))) {
            $query->where('status', $status);
        }

        if ($filter === 'active') {
            $query->where('status', 'active');
        } elseif ($filter === 'unpaid') {
            $query->where('status', 'active')
                ->whereHas('payments', fn ($q) => $q->where('type', 'rent')->whereIn('status', ['pending', 'overdue']));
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

        $contracts = $query->paginate(25)->withQueryString();

        return view('admin.client.contracts.index', [
            'contracts' => $contracts,
            'search' => $search,
            'status' => $status,
            'filter' => $filter,
            'statuses' => config('client_portal.contract_statuses', []),
        ]);
    }

    public function show(Request $request, RentalClientContract $contract): View
    {
        $this->ensureProjectContract($request, $contract);

        $tab = (string) $request->query('tab', 'periods');
        if (! in_array($tab, ['periods', 'deposit', 'fines'], true)) {
            $tab = 'periods';
        }

        $contract->load([
            'client.phones',
            'client.media',
            'vehicle.catalogCar',
            'car.media',
            'rentPayments',
            'depositPayments',
        ]);

        $rentPeriods = $contract->rentPayments
            ->sortByDesc(fn (RentalClientPayment $p) => $p->period_start?->timestamp ?? $p->due_date?->timestamp ?? 0)
            ->values();

        $currentPeriod = $contract->currentRentPeriod();
        $showAll = $request->boolean('all_periods');
        $visiblePeriods = $showAll ? $rentPeriods : $rentPeriods->take(2);

        return view('admin.client.contracts.show', [
            'contract' => $contract,
            'client' => $contract->client,
            'tab' => $tab,
            'rentPeriods' => $rentPeriods,
            'visiblePeriods' => $visiblePeriods,
            'currentPeriod' => $currentPeriod,
            'showAllPeriods' => $showAll,
            'currencies' => config('cars.purchase_currencies', ['UAH' => 'UAH', 'USD' => 'USD', 'EUR' => 'EUR']),
        ]);
    }

    public function createRent(Request $request): View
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

        return view('admin.client.contracts.create-rent', [
            'clients' => $clients,
            'cars' => $cars,
            'presets' => config('client_portal.rent_presets', []),
            'rentTypes' => config('client_portal.rent_types', []),
            'periodUnits' => config('client_portal.rent_period_units', []),
            'currencies' => config('cars.purchase_currencies', ['USD' => 'USD', 'UAH' => 'UAH', 'EUR' => 'EUR']),
            'selectedClientId' => $request->integer('client_id') ?: null,
            'selectedCarId' => $request->integer('car_id') ?: null,
        ]);
    }

    public function storeRent(Request $request): RedirectResponse
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        $data = $request->validate([
            'rental_client_id' => ['required', 'exists:rental_clients,id'],
            'car_id' => ['required', 'exists:cars,id'],
            'preset_key' => ['nullable', 'string', 'max:40'],
            'rent_type' => ['required', 'in:fixed,flexible'],
            'contract_number' => ['nullable', 'string', 'max:60'],
            'period_unit' => ['required', 'in:day,week,month,period_4w'],
            'rent_start' => ['required', 'date'],
            'rent_end' => ['required', 'date', 'after_or_equal:rent_start'],
            'period_cost' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'max:3'],
            'mileage_limit' => ['nullable', 'integer', 'min:0'],
            'excess_mileage_rate' => ['nullable', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'auto_renew' => ['required', 'boolean'],
            'renew_term' => ['nullable', 'integer', 'min:1', 'max:120'],
            'plate_number' => ['nullable', 'string', 'max:20'],
        ]);

        $client = RentalClient::query()
            ->where('project_id', $project->id)
            ->findOrFail((int) $data['rental_client_id']);

        try {
            $result = $this->onboarding->bindCatalogRent($client, [
                'car_id' => (int) $data['car_id'],
                'contract_number' => $data['contract_number'] ?? null,
                'rent_start' => $data['rent_start'],
                'rent_end' => $data['rent_end'],
                'period_cost' => $data['period_cost'],
                'currency' => $data['currency'],
                'preset_key' => $data['preset_key'] ?? null,
                'rent_type' => $data['rent_type'],
                'period_unit' => $data['period_unit'],
                'mileage_limit' => $data['mileage_limit'] ?? null,
                'excess_mileage_rate' => $data['excess_mileage_rate'] ?? null,
                'deposit_amount' => $data['deposit_amount'] ?? null,
                'auto_renew' => $request->boolean('auto_renew'),
                'renew_term' => $data['renew_term'] ?? null,
                'notes' => $data['notes'] ?? null,
                'plate_number' => $data['plate_number'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $contract = $result['contract'];
        $this->notifyClient($client, 'contract.created', [], $contract);

        return redirect()
            ->route('admin.client.contracts.show', $contract)
            ->with('success', 'Договір оренди створено. Авто привʼязано до клієнта.');
    }

    public function storePeriodPayment(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureProjectContract($request, $contract);

        $data = $request->validate([
            'payment_id' => ['nullable', 'exists:rental_client_payments,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $payment = null;
        if (! empty($data['payment_id'])) {
            $payment = $contract->rentPayments()->whereKey((int) $data['payment_id'])->firstOrFail();
        } else {
            $payment = $contract->currentRentPeriod();
        }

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
            ->route('admin.client.contracts.show', [$contract, 'tab' => 'periods'])
            ->with('success', 'Платіж за період підтверджено.');
    }

    public function closePeriod(Request $request, RentalClientContract $contract, RentalClientPayment $payment): RedirectResponse
    {
        $this->ensureProjectContract($request, $contract);
        $this->ensureContractPayment($contract, $payment, 'rent');

        if ($payment->status === 'paid') {
            return back()->with('error', 'Період уже оплачений.');
        }

        $payment->update([
            'status' => 'cancelled',
            'notes' => trim(($payment->notes ? $payment->notes."\n" : '').'Період закрито '.now()->format('d.m.Y H:i')),
        ]);

        return redirect()
            ->route('admin.client.contracts.show', [$contract, 'tab' => 'periods'])
            ->with('success', 'Період закрито.');
    }

    public function destroyPeriod(Request $request, RentalClientContract $contract, RentalClientPayment $payment): RedirectResponse
    {
        $this->ensureProjectContract($request, $contract);
        $this->ensureContractPayment($contract, $payment, 'rent');

        if ($payment->status === 'paid') {
            return back()->with('error', 'Не можна видалити оплачений період.');
        }

        $payment->delete();

        return redirect()
            ->route('admin.client.contracts.show', [$contract, 'tab' => 'periods'])
            ->with('success', 'Період видалено.');
    }

    public function storeDeposit(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureProjectContract($request, $contract);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'currency' => ['required', 'string', 'max:3'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $payment = $contract->client->payments()->create([
            'rental_client_contract_id' => $contract->id,
            'type' => 'deposit',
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
            ->route('admin.client.contracts.show', [$contract, 'tab' => 'deposit'])
            ->with('success', 'Платіж застави додано.');
    }

    public function destroyDeposit(Request $request, RentalClientContract $contract, RentalClientPayment $payment): RedirectResponse
    {
        $this->ensureProjectContract($request, $contract);
        $this->ensureContractPayment($contract, $payment, 'deposit');
        $payment->delete();

        return redirect()
            ->route('admin.client.contracts.show', [$contract, 'tab' => 'deposit'])
            ->with('success', 'Платіж застави видалено.');
    }

    public function terminate(Request $request, RentalClientContract $contract): RedirectResponse
    {
        $this->ensureProjectContract($request, $contract);

        $reason = $request->input('reason') === 'completed' ? 'completed' : 'cancelled';

        try {
            $this->onboarding->terminate($contract, $reason);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->notifyClient($contract->client?->fresh(), 'contract.updated', [], $contract->fresh());

        $msg = $reason === 'completed'
            ? 'Оренду завершено. Авто повернуто на базу.'
            : 'Оренду зупинено. Авто відвʼязано і повернуто на базу.';

        return redirect()
            ->route('admin.client.contracts.index')
            ->with('success', $msg);
    }

    private function ensureProjectContract(Request $request, RentalClientContract $contract): void
    {
        $contract->loadMissing('client');
        /** @var Project $project */
        $project = $request->attributes->get('project');
        if (! $contract->client || $contract->client->project_id !== $project->id || $contract->isBuyout()) {
            abort(404);
        }
    }

    private function ensureContractPayment(RentalClientContract $contract, RentalClientPayment $payment, string $type): void
    {
        if ((int) $payment->rental_client_contract_id !== (int) $contract->id || $payment->type !== $type) {
            abort(404);
        }
    }
}
