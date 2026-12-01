<?php

namespace App\Http\Controllers;

use App\Models\AgencyReview;
use App\Models\Plan;
use App\Services\ExchangeRateService;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(ExchangeRateService $fx): View
    {
        Plan::ensureDefaultPlansExist();

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $locale = app()->getLocale();
        $isRtl = in_array($locale, ['he', 'ar'], true);

        $featuredCodes = ['USD', 'EUR', 'GBP', 'AED', 'TRY', 'CHF'];
        $ratesFromIls = $fx->getRates('ILS');

        $featuredCurrencies = [];
        foreach ($featuredCodes as $code) {
            $meta = ExchangeRateService::getCurrencyMeta($code, $locale);
            $rateToIls = $fx->getRate($code, 'ILS');
            $decimals = $rateToIls < 0.2 ? 4 : 2;
            $sparkSeries = $fx->getHistoricalSeries($code, 'ILS', 7);
            $sparkTrend = $sparkSeries['change_pct'] > 0.05 ? 'up' : ($sparkSeries['change_pct'] < -0.05 ? 'down' : 'flat');

            $featuredCurrencies[] = [
                'code' => $code,
                'symbol' => $meta['symbol'],
                'flag' => $meta['flag'],
                'color' => $meta['color'],
                'name' => $meta['name'],
                'rate_to_ils' => $rateToIls,
                'rate_formatted' => '₪' . number_format($rateToIls, $decimals),
                'pair_label' => "1 {$code} = ₪" . number_format($rateToIls, $decimals),
                'change_pct' => $sparkSeries['change_pct'],
                'trend' => $sparkTrend,
                'spark_path' => ExchangeRateService::buildSparklinePath($sparkSeries['points']),
            ];
        }

        $allCurrencies = [];
        $extraCurrencies = [];
        foreach (array_keys(ExchangeRateService::WORLD_CURRENCIES) as $code) {
            $meta = ExchangeRateService::getCurrencyMeta($code, $locale);
            $rateFromIls = (float) ($ratesFromIls[$code] ?? ($code === 'ILS' ? 1.0 : 0.0));
            if ($rateFromIls <= 0) {
                $rateToIls = $fx->getRate($code, 'ILS');
                $rateFromIls = $rateToIls > 0 ? (1.0 / $rateToIls) : 1.0;
            }

            $item = [
                'code' => $code,
                'symbol' => $meta['symbol'],
                'flag' => $meta['flag'],
                'color' => $meta['color'],
                'name' => $meta['name'],
                'rate_from_ils' => $rateFromIls,
            ];

            $allCurrencies[$code] = $item;
            if ($code !== 'ILS' && ! in_array($code, $featuredCodes, true)) {
                $extraCurrencies[] = $item;
            }
        }

        $approvedReviews = collect();
        try {
            $approvedReviews = AgencyReview::query()
                ->where('is_approved', true)
                ->orderBy('sort_order')
                ->latest()
                ->get();
        } catch (\Throwable) {
            $approvedReviews = collect();
        }

        return view('landing', [
            'plans' => $plans,
            'approvedReviews' => $approvedReviews,
            'locale' => $locale,
            'isRtl' => $isRtl,
            'contactPhoneDisplay' => '050-231-1554',
            'contactPhoneIntl' => '972502311554',
            'featuredCurrencies' => $featuredCurrencies,
            'extraCurrencies' => $extraCurrencies,
            'allCurrencies' => $allCurrencies,
            'fxHistoryRows' => $fx->getClientHistoryTable(90),
        ]);
    }
}
