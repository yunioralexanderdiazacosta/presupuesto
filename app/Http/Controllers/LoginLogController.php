<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LoginLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Super Admin');
    }

    public function __invoke(Request $request)
    {
        $term = $request->term ?? '';
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $logs = LoginLog::with('user.team')
            ->when($term, function ($query, $search) {
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('email', 'like', '%' . $search . '%');
                })
                ->orWhereHas('user.team', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%');
                });
            })
            ->orderByDesc('logged_in_at')
            ->paginate(50)
            ->withQueryString();

        $monthlyLogs = LoginLog::with([
                'user:id,name,email,team_id',
                'user.team:id,name',
            ])
            ->whereBetween('logged_in_at', [$monthStart, $monthEnd])
            ->get(['id', 'user_id', 'logged_in_at']);

        $teamStats = $this->buildMonthlySummary(
            $monthlyLogs,
            fn (LoginLog $log) => $log->user?->team_id ?? 'without-team',
            fn (LoginLog $log) => [
                'id' => $log->user?->team_id ?? 'without-team',
                'name' => $log->user?->team?->name ?? 'Sin empresa',
                'team' => null,
            ]
        );

        $userStats = $this->buildMonthlySummary(
            $monthlyLogs,
            fn (LoginLog $log) => $log->user_id,
            fn (LoginLog $log) => [
                'id' => $log->user_id,
                'name' => $log->user?->name ?? 'Usuario eliminado',
                'team' => $log->user?->team?->name ?? 'Sin empresa',
            ]
        );

        $monthLabel = $monthStart->locale('es')->translatedFormat('F Y');
        $monthlyTotal = $monthlyLogs->count();
        $monthlyUsers = $monthlyLogs->pluck('user_id')->unique()->count();

        return Inertia::render('LoginLogs', compact(
            'logs',
            'term',
            'teamStats',
            'userStats',
            'monthLabel',
            'monthlyTotal',
            'monthlyUsers'
        ));
    }

    private function buildMonthlySummary($logs, callable $groupKey, callable $groupInfo): array
    {
        return $logs
            ->groupBy($groupKey)
            ->map(function ($group) use ($groupInfo) {
                $hourBuckets = $group->countBy(function (LoginLog $log) {
                    return intdiv($log->logged_in_at->hour, 2);
                });
                $peakBucket = $hourBuckets->sortDesc()->keys()->first();
                $peakStart = $peakBucket * 2;
                $info = $groupInfo($group->first());

                return array_merge($info, [
                    'visits' => $group->count(),
                    'active_users' => $group->pluck('user_id')->unique()->count(),
                    'peak_range' => sprintf('%02d:00-%02d:59', $peakStart, $peakStart + 1),
                    'peak_visits' => $hourBuckets->get($peakBucket),
                ]);
            })
            ->sortBy([
                ['visits', 'desc'],
                ['name', 'asc'],
            ])
            ->values()
            ->all();
    }
}
