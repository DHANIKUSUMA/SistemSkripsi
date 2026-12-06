<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiakadSyncLog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiakadSyncLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'source' => ['nullable', 'string', Rule::in(SiakadSyncLog::VALID_SOURCES)],
            'status' => ['nullable', 'string', Rule::in(SiakadSyncLog::VALID_STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $source = $validated['source'] ?? '';
        $status = $validated['status'] ?? '';
        $dateFrom = $validated['date_from'] ?? '';
        $dateTo = $validated['date_to'] ?? '';

        $logs = SiakadSyncLog::with('triggeredBy:id,name,role')
            ->when($source !== '', fn ($query) => $query->where('source', $source))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($dateFrom !== '', function ($query) use ($dateFrom): void {
                $query->where('occurred_at', '>=', CarbonImmutable::parse($dateFrom)->startOfDay());
            })
            ->when($dateTo !== '', function ($query) use ($dateTo): void {
                $query->where('occurred_at', '<=', CarbonImmutable::parse($dateTo)->endOfDay());
            })
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $sources = SiakadSyncLog::VALID_SOURCES;
        $statuses = SiakadSyncLog::VALID_STATUSES;

        return view('admin.siakad-logs.index', compact(
            'logs',
            'sources',
            'statuses',
            'source',
            'status',
            'dateFrom',
            'dateTo'
        ));
    }

    public function show(SiakadSyncLog $log): View
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $log->load('triggeredBy:id,name,role');

        return view('admin.siakad-logs.show', compact('log'));
    }
}
