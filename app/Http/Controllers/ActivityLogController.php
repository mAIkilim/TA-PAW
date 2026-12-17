<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivityLogFilterRequest;
use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Carbon\CarbonImmutable;

class ActivityLogController extends Controller
{
    public function index(ActivityLogFilterRequest $request): \Illuminate\Http\Response
    {
        $filters = $request->validated();
        $logs = ActivityLog::query()
            // Dates are WIB calendar days; compare UTC storage with a half-open range.
            ->when($filters['dari'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', CarbonImmutable::parse($v, 'Asia/Jakarta')->startOfDay()->utc()->format('Y-m-d H:i:s')))
            ->when($filters['sampai'] ?? null, fn ($q, $v) => $q->where('created_at', '<', CarbonImmutable::parse($v, 'Asia/Jakarta')->startOfDay()->addDay()->utc()->format('Y-m-d H:i:s')))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when(isset($filters['q']) && $filters['q'] !== '', function ($query) use ($filters) {
                $value = $filters['q'];
                // Bound literal substring search: %, _ and ! are not user wildcards.
                $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value).'%';
                $query->where(fn ($q) => $q->whereRaw("description LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("subject_type LIKE ? ESCAPE '!'", [$term])
                    ->when(ctype_digit($value), fn ($q) => $q->orWhere('subject_id', (int) $value)));
            })
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->appends($request->safe()->except('page'));

        return response()->view('activity-logs', ['logs' => $logs, 'filters' => $filters, 'labels' => ActivityLogService::LABELS])
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
