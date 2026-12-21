<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Services\StoreAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StoreStatusController extends Controller
{
    public function update(Request $request, StoreAvailability $storeAvailability): RedirectResponse
    {
        $validated = $request->validate([
            'availability_mode' => ['required', 'in:automatic,manual'],
            'is_online' => ['required', 'boolean'],
        ]);

        $storeSetting = StoreSetting::current();
        $storeSetting->update([
            'availability_mode' => $validated['availability_mode'],
            'is_online' => $validated['is_online'],
        ]);

        if ($validated['availability_mode'] === 'automatic') {
            $storeAvailability->synchronize();
        }

        return back()->with('success', __('store.store_status_updated'));
    }
}
