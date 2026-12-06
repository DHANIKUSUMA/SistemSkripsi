<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInactivityConfigurationRequest;
use App\Services\Skripsi\InactivityThresholdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InactivityConfigurationController extends Controller
{
    public function index(InactivityThresholdService $thresholds): View
    {
        return view('admin.inactivity-configuration.index', [
            'thresholds' => $thresholds->current(),
        ]);
    }

    public function update(
        UpdateInactivityConfigurationRequest $request,
        InactivityThresholdService $thresholds
    ): RedirectResponse {
        $validated = $request->validated();

        $thresholds->update(
            (int) $validated['warning_days'],
            (int) $validated['passive_days'],
        );

        return redirect()
            ->route('admin.inactivity-configuration.index')
            ->with('success', 'Threshold auto-flagging berhasil diperbarui.');
    }
}
