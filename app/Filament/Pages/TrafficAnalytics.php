<?php

namespace App\Filament\Pages;

use App\Models\SiteVisit;
use App\Models\Tenant;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrafficAnalytics extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.traffic-analytics';

    public string $range = '7d';

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_traffic_nav');
    }

    public function getTitle(): string
    {
        return __('ui.admin_traffic_title');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public function setRange(string $range): void
    {
        if (in_array($range, ['today', '7d', '30d', 'all'], true)) {
            $this->range = $range;
        }
    }

    protected function resolveFromDate(): ?Carbon
    {
        return match ($this->range) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            '30d' => now()->subDays(29)->startOfDay(),
            default => null,
        };
    }

    protected function getViewData(): array
    {
        if (! Schema::hasTable('site_visits')) {
            return [
                'tableReady' => false,
            ];
        }

        $from = $this->resolveFromDate();
        $baseQuery = SiteVisit::query();
        if ($from) {
            $baseQuery->where('visited_date', '>=', $from->toDateString());
        }

        $totalViews = (clone $baseQuery)->count();
        $uniqueVisitors = (clone $baseQuery)->distinct('visitor_hash')->count('visitor_hash');

        $metaQuery = (clone $baseQuery)->whereIn('source', ['facebook', 'instagram']);
        $metaUnique = (clone $metaQuery)->distinct('visitor_hash')->count('visitor_hash');
        $metaViews = (clone $metaQuery)->count();

        $registerQuery = (clone $baseQuery)->where(function ($q) {
            $q->where('path', '/register')->orWhere('path', 'like', '/auth/google%');
        });
        $registerUnique = (clone $registerQuery)->distinct('visitor_hash')->count('visitor_hash');
        $registerRate = $uniqueVisitors > 0 ? round(($registerUnique / $uniqueVisitors) * 100, 1) : 0.0;

        $tenantQuery = Tenant::query();
        if ($from) {
            $tenantQuery->where('created_at', '>=', $from);
        }
        $signupsCount = $tenantQuery->count();
        $conversionRate = $uniqueVisitors > 0 ? round(($signupsCount / $uniqueVisitors) * 100, 1) : 0.0;

        $mobileCount = (clone $baseQuery)->where('device', 'mobile')->distinct('visitor_hash')->count('visitor_hash');
        $desktopCount = (clone $baseQuery)->where('device', 'desktop')->distinct('visitor_hash')->count('visitor_hash');
        $tabletCount = (clone $baseQuery)->where('device', 'tablet')->distinct('visitor_hash')->count('visitor_hash');
        $mobilePct = $uniqueVisitors > 0 ? (int) round(($mobileCount / $uniqueVisitors) * 100) : 0;

        // Sources breakdown
        $sourcesRaw = (clone $baseQuery)
            ->select(
                'source',
                DB::raw('COUNT(*) as views'),
                DB::raw('COUNT(DISTINCT visitor_hash) as uniques')
            )
            ->groupBy('source')
            ->orderByDesc('uniques')
            ->get();

        $sources = $sourcesRaw->map(function ($row) use ($uniqueVisitors) {
            $u = (int) $row->uniques;

            return [
                'source' => (string) $row->source,
                'views' => (int) $row->views,
                'uniques' => $u,
                'pct' => $uniqueVisitors > 0 ? (int) round(($u / $uniqueVisitors) * 100) : 0,
            ];
        });

        // Campaigns breakdown (utm_campaign)
        $campaigns = (clone $baseQuery)
            ->whereNotNull('utm_campaign')
            ->where('utm_campaign', '!=', '')
            ->select(
                'utm_campaign',
                'source',
                DB::raw('COUNT(*) as views'),
                DB::raw('COUNT(DISTINCT visitor_hash) as uniques')
            )
            ->groupBy('utm_campaign', 'source')
            ->orderByDesc('uniques')
            ->limit(15)
            ->get();

        // Top pages breakdown
        $topPages = (clone $baseQuery)
            ->select(
                'path',
                DB::raw('COUNT(*) as views'),
                DB::raw('COUNT(DISTINCT visitor_hash) as uniques')
            )
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get();

        // 14-day daily trend chart
        $chartStart = now()->subDays(13)->startOfDay();
        $dailyRows = SiteVisit::query()
            ->where('visited_date', '>=', $chartStart->toDateString())
            ->select(
                'visited_date',
                DB::raw('COUNT(*) as views'),
                DB::raw('COUNT(DISTINCT visitor_hash) as uniques'),
                DB::raw("COUNT(DISTINCT CASE WHEN source IN ('facebook', 'instagram') THEN visitor_hash END) as meta_uniques")
            )
            ->groupBy('visited_date')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->visited_date)->toDateString());

        $dailyChart = [];
        $maxDaily = 1;
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->toDateString();
            $row = $dailyRows->get($key);
            $uniques = (int) ($row->uniques ?? 0);
            $metaU = (int) ($row->meta_uniques ?? 0);
            $views = (int) ($row->views ?? 0);
            if ($uniques > $maxDaily) {
                $maxDaily = $uniques;
            }
            $dailyChart[] = [
                'date' => $d->format('d/m'),
                'uniques' => $uniques,
                'meta_uniques' => $metaU,
                'views' => $views,
            ];
        }

        // Recent live visits
        $recentVisits = (clone $baseQuery)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $appUrl = rtrim((string) config('app.url', 'https://tourism.asafdigital.com'), '/');

        return [
            'tableReady' => true,
            'totalViews' => $totalViews,
            'uniqueVisitors' => $uniqueVisitors,
            'metaUnique' => $metaUnique,
            'metaViews' => $metaViews,
            'registerUnique' => $registerUnique,
            'registerRate' => $registerRate,
            'signupsCount' => $signupsCount,
            'conversionRate' => $conversionRate,
            'mobileCount' => $mobileCount,
            'desktopCount' => $desktopCount,
            'tabletCount' => $tabletCount,
            'mobilePct' => $mobilePct,
            'sources' => $sources,
            'campaigns' => $campaigns,
            'topPages' => $topPages,
            'dailyChart' => $dailyChart,
            'maxDaily' => $maxDaily,
            'recentVisits' => $recentVisits,
            'fbLandingUrl' => $appUrl . '/?utm_source=facebook&utm_medium=cpc&utm_campaign=fb_launch',
            'fbRegisterUrl' => $appUrl . '/register?utm_source=facebook&utm_medium=cpc&utm_campaign=fb_launch',
        ];
    }
}
