<?php

namespace App\Http\Controllers\Admin\ClientPortal;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ClientPortal\ClientPortalSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientPortalSettingsController extends Controller
{
    public function __construct(
        private readonly ClientPortalSettings $settings,
    ) {}

    public function edit(Request $request): View
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        return view('admin.client.settings.edit', [
            'usdRate' => $this->settings->usdUahRate($project->id),
            'invoiceTemplate' => $this->settings->invoiceTemplate($project->id),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Project $project */
        $project = $request->attributes->get('project');

        $data = $request->validate([
            'usd_uah_rate' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'invoice_template' => ['nullable', 'string', 'max:100000'],
        ]);

        $this->settings->saveUsdUahRate($project->id, (float) $data['usd_uah_rate']);

        if (array_key_exists('invoice_template', $data) && $data['invoice_template'] !== null) {
            $this->settings->saveInvoiceTemplate($project->id, $data['invoice_template']);
        }

        return back()->with('success', 'Настройки клиентского портала сохранены.');
    }
}
