<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Services\DashboardActionService;
use App\Support\ActivityLogFormatter;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardActionService $dashboard): View
    {
        $metrics = $dashboard->getSummaryMetrics();
        $actions = $dashboard->getActionSummary();
        $villaPerformance = $dashboard->getVillaPerformance();

        $recentBookings = Booking::query()
            ->with(['villa:id,nama', 'guest:id,nama,wa_number'])
            ->latest('id')
            ->limit(10)
            ->get();

        $recentLogs = ActivityLog::query()
            ->with('user:id,name,role')
            ->latest('id')
            ->limit(8)
            ->get();

        $formattedRecentLogs = $recentLogs->mapWithKeys(
            fn (ActivityLog $log) => [$log->id => ActivityLogFormatter::format($log)]
        );

        return view('admin.dashboard', [
            'metrics' => $metrics,
            'actions' => $actions,
            'villaPerformance' => $villaPerformance,
            'recentBookings' => $recentBookings,
            'recentLogs' => $recentLogs,
            'formattedRecentLogs' => $formattedRecentLogs,
        ]);
    }
}
