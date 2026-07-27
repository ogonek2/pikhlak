<?php

namespace App\Http\Controllers\Admin\ClientPortal;

use App\Http\Controllers\Admin\ClientPortal\Concerns\NotifiesRentalClient;
use App\Http\Controllers\Admin\ClientPortal\Concerns\RespondsWithClientProfile;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\RentalClient;
use App\Models\RentalClientMedia;
use App\Services\Bot\BotRegistry;
use App\Services\ClientBot\ClientAccountLinker;
use App\Services\ClientPortal\ClientMediaService;
use App\Services\ClientPortal\RentalClientProfileService;
use App\Services\Rental\FleetConsistencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RentalClientController extends Controller
{
    use NotifiesRentalClient;
    use RespondsWithClientProfile;

    public function __construct(
        private readonly RentalClientProfileService $profile,
        private readonly ClientAccountLinker $linker,
        private readonly BotRegistry $bots,
        private readonly ClientMediaService $media,
        private readonly FleetConsistencyService $fleet,
    ) {}

    public function index(Request $request): View
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $mode = $request->query('mode');

        $query = RentalClient::query()
            ->with(['phones', 'vehicles.catalogCar.media', 'contracts'])
            ->where('project_id', $project->id);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('full_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('patronymic', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('passport_number', 'like', $like)
                    ->orWhere('driver_license', 'like', $like)
                    ->orWhereHas('phones', fn ($pq) => $pq->where('phone', 'like', $like))
                    ->orWhereHas('vehicles', fn ($vq) => $vq
                        ->where('plate_number', 'like', $like)
                        ->orWhere('make', 'like', $like)
                        ->orWhere('model', 'like', $like));
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($mode === 'buyout') {
            $query->whereHas('contracts', fn ($q) => $q->where('status', 'active')->where('buyout_option', true));
        }

        $titles = [
            'buyout' => 'Викуп',
        ];

        return view('admin.client.clients.index', [
            'clients' => $query->latest()->paginate(40)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'mode' => $mode,
            'pageTitle' => $titles[$mode] ?? 'Усі клієнти',
            'statuses' => config('client_portal.client_statuses', []),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.client.clients.form', [
            'client' => new RentalClient(['status' => 'active']),
            'statuses' => config('client_portal.client_statuses', []),
            'cityKnowledge' => config('client_portal.city_knowledge', []),
            'formTab' => 'info',
            'isCreate' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        $request->validate([
            'primary_phone' => ['required', 'string', 'max:40'],
        ]);
        $clientData = $this->validateClient($request);

        $client = RentalClient::query()->create([
            ...$clientData,
            'project_id' => $project->id,
            'bot_id' => $this->bots->client($project)->id,
            'link_token' => Str::lower(Str::random(10)),
            'notifications_enabled' => true,
        ]);

        if ($phone = trim((string) $request->input('primary_phone'))) {
            $client->phones()->create([
                'label' => 'mobile',
                'phone' => $phone,
                'is_primary' => true,
            ]);
        }

        return redirect()
            ->route('admin.client.clients.show', [$client, 'tab' => 'information'])
            ->with('success', 'Клієнта створено. Договір оренди можна додати окремо.');
    }

    public function show(Request $request, RentalClient $client): View
    {
        $this->ensureProjectClient($request, $client);
        $client->load([
            'phones',
            'media',
            'vehicles.catalogCar.media',
            'contracts.vehicle.catalogCar',
            'contracts.car',
            'payments',
        ]);

        $tab = $request->string('tab')->toString() ?: 'information';
        if (! in_array($tab, ['information', 'files', 'finances'], true)) {
            $tab = 'information';
        }

        $payments = $client->payments;
        $paidTotal = (float) $payments->where('status', 'paid')->sum('amount');
        $debtTotal = (float) $payments->whereIn('status', ['pending', 'overdue'])->sum('amount');

        return view('admin.client.clients.show', [
            'client' => $client,
            'tab' => $tab,
            'statuses' => config('client_portal.client_statuses', []),
            'paidTotal' => $paidTotal,
            'debtTotal' => $debtTotal,
            'activeContracts' => $client->contracts->where('status', 'active')->values(),
            'allContracts' => $client->contracts->sortByDesc('rent_start')->values(),
        ]);
    }

    public function edit(Request $request, RentalClient $client): View
    {
        $this->ensureProjectClient($request, $client);
        $client->load(['phones', 'media']);

        return view('admin.client.clients.form', [
            'client' => $client,
            'statuses' => config('client_portal.client_statuses', []),
            'cityKnowledge' => config('client_portal.city_knowledge', []),
            'formTab' => $request->string('tab')->toString() === 'media' ? 'media' : 'info',
            'isCreate' => false,
        ]);
    }

    public function update(Request $request, RentalClient $client): RedirectResponse|JsonResponse
    {
        $this->ensureProjectClient($request, $client);

        $data = $this->validateClient($request);

        if (! $request->filled('telegram_chat_id') && $client->telegram_chat_id) {
            $data['telegram_chat_id'] = $client->telegram_chat_id;
        }

        if (! $request->filled('telegram_user_id') && $client->telegram_user_id) {
            $data['telegram_user_id'] = $client->telegram_user_id;
        }

        $client->fill($data);
        $client->syncFullNameFromParts();
        $client->save();

        if ($phone = trim((string) $request->input('primary_phone'))) {
            $primary = $client->phones()->where('is_primary', true)->first()
                ?? $client->phones()->first();
            if ($primary) {
                $primary->update(['phone' => $phone]);
            } else {
                $client->phones()->create([
                    'label' => 'mobile',
                    'phone' => $phone,
                    'is_primary' => true,
                ]);
            }
        }

        $this->notifyClient($client, 'profile.updated', [], $client);

        if ($request->expectsJson()) {
            return $this->clientProfileResponse($request, $client, 'Клієнта оновлено.');
        }

        $returnTab = $request->string('return_tab')->toString() ?: 'information';

        return redirect()
            ->route('admin.client.clients.show', [$client, 'tab' => $returnTab])
            ->with('success', 'Клієнта оновлено.');
    }

    public function storeMedia(Request $request, RentalClient $client): RedirectResponse
    {
        $this->ensureProjectClient($request, $client);
        $kind = $request->string('kind')->toString();
        if (! in_array($kind, ['photo', 'license', 'document'], true)) {
            $kind = 'document';
        }

        $maxKb = 10240;
        $request->validate([
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:'.$maxKb],
            'licenses' => ['nullable', 'array', 'max:10'],
            'licenses.*' => ['file', 'max:'.$maxKb],
            'documents' => ['nullable', 'array', 'max:20'],
            'documents.*' => ['file', 'max:'.$maxKb],
        ]);

        $count = $this->media->uploadFromRequest($request, $client, $kind);

        return redirect()
            ->route('admin.client.clients.show', [$client, 'tab' => 'files'])
            ->with('success', "Завантажено файлів: {$count}.");
    }

    public function destroyMedia(Request $request, RentalClient $client, RentalClientMedia $media): RedirectResponse
    {
        $this->ensureProjectClient($request, $client);
        if ($media->rental_client_id !== $client->id) {
            abort(404);
        }
        $this->media->delete($media);

        return redirect()
            ->route('admin.client.clients.show', [$client, 'tab' => 'files'])
            ->with('success', 'Файл видалено.');
    }

    public function destroy(Request $request, RentalClient $client): RedirectResponse
    {
        $this->ensureProjectClient($request, $client);
        $released = $this->fleet->releaseClientContracts($client);
        $this->media->deleteAll($client->load('media'));
        $client->delete();

        $msg = 'Клієнта видалено.';
        if ($released > 0) {
            $msg .= " Розірвано договорів: {$released}, авто повернуто на базу.";
        }

        return redirect()
            ->route('admin.client.clients.index')
            ->with('success', $msg);
    }

    public function claimTelegram(Request $request, RentalClient $client): RedirectResponse|JsonResponse
    {
        $this->ensureProjectClient($request, $client);

        /** @var Project $project */
        $project = $request->attributes->get('project');
        $claimed = $this->linker->claimTelegramForClient($client->load('phones'), $this->bots->client($project)->id);

        if (! $claimed) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Не знайдено привʼязку Telegram за цим телефоном.'], 422);
            }

            return back()->with('error', 'Не знайдено привʼязку Telegram за цим телефоном.');
        }

        return $this->clientProfileResponse($request, $claimed, 'Telegram привʼязано до картки клієнта.');
    }

    /** @return array<string, mixed> */
    private function validateClient(Request $request): array
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'patronymic' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:160'],
            'passport_number' => ['nullable', 'string', 'max:60'],
            'passport_issued_by' => ['nullable', 'string', 'max:255'],
            'address_registered' => ['nullable', 'string', 'max:255'],
            'address_residence' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:32'],
            'driver_license' => ['nullable', 'string', 'max:60'],
            'birth_date' => ['nullable', 'date'],
            'taxi_experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'city_knowledge' => ['nullable', 'string', 'max:40'],
            'telegram_user_id' => ['nullable', 'integer'],
            'telegram_chat_id' => ['nullable', 'integer'],
            'status' => ['required', 'in:active,paused,completed,archived'],
            'notifications_enabled' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['notifications_enabled'] = $request->boolean('notifications_enabled', true);
        $parts = array_filter([
            $data['last_name'] ?? null,
            $data['first_name'] ?? null,
            $data['patronymic'] ?? null,
        ]);
        $data['full_name'] = implode(' ', $parts);

        return $data;
    }

    private function ensureProjectClient(Request $request, RentalClient $client): void
    {
        if ($client->project_id !== $request->attributes->get('project')->id) {
            abort(404);
        }
    }
}
