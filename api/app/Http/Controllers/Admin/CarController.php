<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarCategory;
use App\Models\Project;
use App\Models\RentalClientContract;
use App\Models\RentalClientInsurance;
use App\Models\RentalClientPayment;
use App\Models\RentalClientVehicle;
use App\Services\Cars\CarAiEnrichmentService;
use App\Services\Cars\CarMediaService;
use App\Services\Rental\FleetConsistencyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarController extends Controller
{
    public function __construct(
        private readonly CarMediaService $media,
        private readonly CarAiEnrichmentService $aiEnrich,
        private readonly FleetConsistencyService $fleet,
    ) {}

    public function index(Request $request): View
    {
        $project = $this->project($request);

        $query = Car::query()
            ->with('media')
            ->where('project_id', $project->id);

        if ($fleet = $request->string('fleet_status')->toString()) {
            $query->where('fleet_status', $fleet);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = trim($request->string('q')->toString())) {
            $like = '%'.mb_strtolower($search).'%';
            $plateIds = RentalClientVehicle::query()
                ->where('plate_number', 'like', '%'.$search.'%')
                ->whereNotNull('car_id')
                ->pluck('car_id');

            $query->where(function ($q) use ($like, $plateIds, $search): void {
                $q->whereRaw('LOWER(make) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(model) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(vin) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(specs, '$.plate_number'))) LIKE ?", [$like]);
                if ($plateIds->isNotEmpty()) {
                    $q->orWhereIn('id', $plateIds);
                }
            });
        }

        $cars = $query
            ->orderByRaw("FIELD(fleet_status, 'buyout', 'rent', 'at_base')")
            ->orderByDesc('updated_at')
            ->paginate(40)
            ->withQueryString();

        $carIds = $cars->getCollection()->pluck('id');
        $contracts = RentalClientContract::query()
            ->whereIn('car_id', $carIds)
            ->where('status', 'active')
            ->with(['client.phones', 'vehicle'])
            ->get()
            ->keyBy('car_id');

        $clientIds = $contracts->pluck('rental_client_id')->unique()->filter();
        $insurances = RentalClientInsurance::query()
            ->whereIn('rental_client_id', $clientIds)
            ->orderByDesc('valid_until')
            ->get()
            ->groupBy('rental_client_id');

        return view('admin.cars.index', [
            'cars' => $cars,
            'contracts' => $contracts,
            'insurances' => $insurances,
            'search' => $search ?? '',
            'status' => $status ?? '',
            'fleetStatus' => $fleet ?? '',
            'fleetStatuses' => config('client_portal.fleet_statuses', []),
            'catalogStatuses' => config('cars.catalog_statuses', []),
        ]);
    }

    public function show(Request $request, Car $car): View
    {
        $this->ensureProjectCar($request, $car);
        $car->load('media', 'category', 'attributes');

        $tab = $request->string('tab')->toString() ?: 'information';
        if (! in_array($tab, ['information', 'files', 'payments'], true)) {
            $tab = 'information';
        }

        $contract = RentalClientContract::query()
            ->where('car_id', $car->id)
            ->where('status', 'active')
            ->with(['client' => fn ($q) => $q->withTrashed()->with('phones'), 'vehicle'])
            ->latest('rent_start')
            ->first();

        $client = $contract?->client;
        $orphanLock = $contract && (! $client || $client->trashed());

        $payments = collect();
        $paymentSummary = ['UAH' => 0.0, 'USD' => 0.0, 'EUR' => 0.0];

        if ($tab === 'payments' && $contract) {
            $payments = RentalClientPayment::query()
                ->where('rental_client_id', $contract->rental_client_id)
                ->when($request->filled('from'), fn ($q) => $q->whereDate('due_date', '>=', $request->date('from')))
                ->when($request->filled('to'), fn ($q) => $q->whereDate('due_date', '<=', $request->date('to')))
                ->when($request->filled('remark'), fn ($q) => $q->where('notes', 'like', '%'.$request->string('remark').'%'))
                ->orderByDesc('due_date')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();

            $paid = RentalClientPayment::query()
                ->where('rental_client_id', $contract->rental_client_id)
                ->where('status', 'paid')
                ->get();

            $currency = strtoupper($contract->currency ?? 'USD');
            foreach ($paid as $p) {
                $paymentSummary[$currency] = ($paymentSummary[$currency] ?? 0) + (float) $p->amount;
            }
        }

        return view('admin.cars.show', [
            'car' => $car,
            'tab' => $tab,
            'contract' => $contract,
            'client' => ($client && ! $client->trashed()) ? $client : null,
            'orphanLock' => $orphanLock,
            'trashedClient' => ($client && $client->trashed()) ? $client : null,
            'payments' => $payments,
            'paymentSummary' => $paymentSummary,
            'aiAvailable' => $this->aiEnrich->isAvailable(),
            'bodyTypes' => config('cars.body_types', []),
            'transmissions' => config('cars.transmissions', []),
            'mileageUnits' => config('cars.mileage_units', []),
            'purchaseCurrencies' => config('cars.purchase_currencies', []),
        ]);
    }

    public function releaseToBase(Request $request, Car $car): RedirectResponse
    {
        $this->ensureProjectCar($request, $car);
        $result = $this->fleet->releaseCar($car);

        return redirect()
            ->route('admin.cars.show', [$car, 'tab' => 'information'])
            ->with('success', implode(' ', $result['messages']));
    }

    public function create(Request $request): View
    {
        $project = $this->project($request);

        return view('admin.cars.form', [
            'car' => new Car([
                'status' => 'draft',
                'currency' => 'USD',
                'fleet_status' => Car::FLEET_AT_BASE,
                'project_id' => $project->id,
                'specs' => ['mileage_unit' => 'km', 'purchase_currency' => 'USD'],
            ]),
            'categories' => $this->categories($project),
            'aiAvailable' => $this->aiEnrich->isAvailable(),
            'bodyTypes' => config('cars.body_types', []),
            'transmissions' => config('cars.transmissions', []),
            'mileageUnits' => config('cars.mileage_units', []),
            'purchaseCurrencies' => config('cars.purchase_currencies', []),
            'catalogStatuses' => config('cars.catalog_statuses', []),
            'formTab' => $this->formTab($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = $this->project($request);
        $data = $this->validated($request);
        $data['project_id'] = $project->id;
        $data['fleet_status'] = $data['fleet_status'] ?? Car::FLEET_AT_BASE;
        $data = $this->applyPublishTimestamp($data);

        $car = Car::query()->create($data);
        $count = $this->media->uploadFromRequest($request, $car);

        $flash = "Автомобіль додано. Файлів: {$count}.";
        if ($request->boolean('ai_enrich', true)) {
            $flash .= ' '.$this->runAiEnrich($car, $project, $request->boolean('ai_overwrite_description'));
        }

        // After create → media tab to upload photos/docs
        return redirect()
            ->route('admin.cars.edit', [$car, 'tab' => 'media'])
            ->with('success', $flash);
    }

    public function edit(Request $request, Car $car): View
    {
        $this->ensureProjectCar($request, $car);
        $car->load('media');

        return view('admin.cars.form', [
            'car' => $car,
            'categories' => $this->categories($car->project),
            'aiAvailable' => $this->aiEnrich->isAvailable(),
            'bodyTypes' => config('cars.body_types', []),
            'transmissions' => config('cars.transmissions', []),
            'mileageUnits' => config('cars.mileage_units', []),
            'purchaseCurrencies' => config('cars.purchase_currencies', []),
            'catalogStatuses' => config('cars.catalog_statuses', []),
            'formTab' => $this->formTab($request),
        ]);
    }

    public function update(Request $request, Car $car): RedirectResponse
    {
        $this->ensureProjectCar($request, $car);
        $data = $this->validated($request);

        if ($data['status'] === 'published' && ! $car->published_at) {
            $data['published_at'] = now();
        }
        if ($data['status'] !== 'published') {
            $data['published_at'] = $car->published_at;
        }

        // Preserve existing specs keys not in form
        $data['specs'] = array_merge($car->specs ?? [], $data['specs']);

        $car->update($data);
        $this->media->deleteByIds($car, (array) $request->input('delete_media', []));
        $count = $this->media->uploadFromRequest($request, $car);

        if ($request->filled('media_order')) {
            $this->media->reorder($car, array_filter(explode(',', $request->input('media_order'))));
        }

        $flash = "Сохранено. Новых файлов: {$count}.";
        if ($request->boolean('ai_enrich')) {
            $flash .= ' '.$this->runAiEnrich($car, $car->project, $request->boolean('ai_overwrite_description'));
        }

        $tab = $request->string('return_tab')->toString();
        $route = $tab
            ? route('admin.cars.show', [$car, 'tab' => $tab])
            : route('admin.cars.show', $car);

        return redirect($route)->with('success', $flash);
    }

    public function generateAi(Request $request, Car $car): RedirectResponse
    {
        $this->ensureProjectCar($request, $car);
        $project = $this->project($request);
        $result = $this->aiEnrich->enrich($car->fresh(['category']), $project, $request->boolean('overwrite', true));

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function destroyMedia(Request $request, Car $car, \App\Models\CarMedia $media): RedirectResponse
    {
        $this->ensureProjectCar($request, $car);
        if ($media->car_id !== $car->id) {
            abort(404);
        }
        $this->media->deleteByIds($car, [$media->id]);

        return redirect()
            ->route('admin.cars.show', [$car, 'tab' => 'files'])
            ->with('success', 'Файл видалено.');
    }

    public function destroy(Request $request, Car $car): RedirectResponse
    {
        $this->ensureProjectCar($request, $car);
        $this->media->deleteAll($car);
        $car->delete();

        return redirect()->route('admin.cars.index')->with('success', 'Автомобиль удалён.');
    }

    public function duplicate(Request $request, Car $car): RedirectResponse
    {
        $this->ensureProjectCar($request, $car);
        $car->load('media');

        $copy = $car->replicate(['uuid', 'published_at', 'vin', 'external_id']);
        $copy->status = 'draft';
        $copy->fleet_status = Car::FLEET_AT_BASE;
        $copy->published_at = null;
        $copy->save();

        foreach ($car->media as $media) {
            $disk = $media->disk;
            $ext = pathinfo($media->path, PATHINFO_EXTENSION) ?: 'jpg';
            $newPath = "cars/{$copy->id}/".\Illuminate\Support\Str::uuid().'.'.$ext;
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($media->path)) {
                \Illuminate\Support\Facades\Storage::disk($disk)->copy($media->path, $newPath);
            } else {
                $newPath = $media->path;
            }
            $copy->media()->create([
                'type' => $media->type,
                'kind' => $media->kind ?? 'gallery',
                'path' => $newPath,
                'disk' => $disk,
                'sort' => $media->sort,
                'alt' => $copy->title(),
            ]);
        }

        return redirect()
            ->route('admin.cars.edit', $copy)
            ->with('success', 'Копия создана.');
    }

    private function validated(Request $request): array
    {
        $maxKb = (int) config('cars.photos.max_upload_kb', 10240);

        $data = $request->validate([
            'make' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1990', 'max:2030'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:3'],
            'status' => ['required', 'in:draft,published,reserved,sold,archived'],
            'fleet_status' => ['nullable', 'in:at_base,rent,buyout'],
            'category_id' => ['nullable', 'exists:car_categories,id'],
            'vin' => ['nullable', 'string', 'max:32'],
            'description' => ['nullable', 'string'],
            'plate_number' => ['nullable', 'string', 'max:20'],
            'body_type' => ['nullable', 'string', 'max:40'],
            'color' => ['nullable', 'string', 'max:60'],
            'transmission' => ['nullable', 'string', 'max:40'],
            'engine_volume' => ['nullable', 'string', 'max:40'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'purchase_currency' => ['nullable', 'string', 'max:3'],
            'mileage' => ['nullable', 'string', 'max:50'],
            'mileage_unit' => ['nullable', 'string', 'max:10'],
            'location' => ['nullable', 'string', 'max:120'],
            'tech_passport_number' => ['nullable', 'string', 'max:60'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'max:'.$maxKb],
            'tech_passport' => ['nullable', 'file', 'max:'.$maxKb],
            'tech_passports' => ['nullable', 'array', 'max:10'],
            'tech_passports.*' => ['file', 'max:'.$maxKb],
            'documents' => ['nullable', 'array', 'max:10'],
            'documents.*' => ['file', 'max:'.$maxKb],
            'delete_media' => ['nullable', 'array'],
            'delete_media.*' => ['integer'],
        ]);

        $data['specs'] = array_filter([
            'plate_number' => $data['plate_number'] ?? null,
            'body_type' => $data['body_type'] ?? null,
            'color' => $data['color'] ?? null,
            'transmission' => $data['transmission'] ?? null,
            'engine' => $data['engine_volume'] ?? null,
            'engine_volume' => $data['engine_volume'] ?? null,
            'purchase_date' => $data['purchase_date'] ?? null,
            'purchase_price' => $data['purchase_price'] ?? null,
            'purchase_currency' => $data['purchase_currency'] ?? null,
            'mileage' => $data['mileage'] ?? null,
            'mileage_unit' => $data['mileage_unit'] ?? 'km',
            'location' => $data['location'] ?? null,
            'tech_passport_number' => $data['tech_passport_number'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        unset(
            $data['plate_number'],
            $data['body_type'],
            $data['color'],
            $data['transmission'],
            $data['engine_volume'],
            $data['purchase_date'],
            $data['purchase_price'],
            $data['purchase_currency'],
            $data['mileage'],
            $data['mileage_unit'],
            $data['location'],
            $data['tech_passport_number'],
            $data['photos'],
            $data['tech_passport'],
            $data['tech_passports'],
            $data['documents'],
            $data['delete_media'],
        );

        return $data;
    }

    private function formTab(Request $request): string
    {
        $tab = $request->string('tab')->toString();

        return in_array($tab, ['info', 'media'], true) ? $tab : 'info';
    }

    private function applyPublishTimestamp(array $data): array
    {
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function project(Request $request): Project
    {
        return $request->attributes->get('project');
    }

    private function ensureProjectCar(Request $request, Car $car): void
    {
        $project = $this->project($request);
        if ($car->project_id !== $project->id) {
            abort(404);
        }
    }

    private function categories(Project $project)
    {
        return CarCategory::query()->where('project_id', $project->id)->orderBy('name')->get();
    }

    private function runAiEnrich(Car $car, Project $project, bool $overwriteDescription): string
    {
        $result = $this->aiEnrich->enrich($car->fresh(['category']), $project, $overwriteDescription);

        return $result['message'];
    }
}
