<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\PricingService;
use App\Support\ActivityLogFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $aksi = trim((string) $request->query('aksi', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $q = trim((string) $request->query('q', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));

        $categoryMap = ActivityLogFormatter::categoryActions();
        $categoryActions = ($kategori !== '' && isset($categoryMap[$kategori]))
            ? $categoryMap[$kategori]
            : null;

        $logs = ActivityLog::query()
            ->with('user:id,name,role')
            ->when($aksi !== '', fn ($builder) => $builder->where('aksi', 'like', "%{$aksi}%"))
            ->when($categoryActions !== null, fn ($builder) => $builder->whereIn('aksi', $categoryActions))
            ->when($tanggal !== '', fn ($builder) => $builder->whereDate('created_at', $tanggal))
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('aksi', 'like', "%{$q}%")
                        ->orWhere('entitas', 'like', "%{$q}%")
                        ->orWhere('perubahan', 'like', "%{$q}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $todayStr = Carbon::today(PricingService::TZ)->toDateString();
        $summary = [
            'total' => ActivityLog::query()->count(),
            'today' => ActivityLog::query()->whereDate('created_at', $todayStr)->count(),
            'ktp_audit' => ActivityLog::query()->whereIn('aksi', ['upload_ktp', 'view_ktp', 'delete_ktp'])->count(),
            'followups' => ActivityLog::query()->where('aksi', 'followup_wa_client')->count(),
        ];

        $formattedLogs = $logs->getCollection()->mapWithKeys(
            fn (ActivityLog $log) => [$log->id => ActivityLogFormatter::format($log)]
        );

        return view('admin.activity-logs.index', [
            'logs' => $logs,
            'formattedLogs' => $formattedLogs,
            'aksi' => $aksi,
            'kategori' => $kategori,
            'q' => $q,
            'tanggal' => $tanggal,
            'categories' => ActivityLogFormatter::categories(),
            'summary' => $summary,
        ]);
    }
}
