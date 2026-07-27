<?php

namespace App\Http\Controllers\Admin\ClientPortal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FleetCarsController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('admin.cars.index', $request->query());
    }
}
