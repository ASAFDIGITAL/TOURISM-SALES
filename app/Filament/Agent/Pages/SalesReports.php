<?php

namespace App\Filament\Agent\Pages;

use App\Filament\Agent\Actions\DownloadItineraryAction;
use App\Models\Payment;
use App\Models\Trip;
use App\Services\ExchangeRateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class SalesReports extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static string $view = 'filament.agent.pages.sales-reports';

    public ?string $fromDate = null;
    public ?string $toDate = null;
    public ?string $paymentMethod = '';
    public ?string $currencyFilter = '';

    public function updatedPaymentMethod(): void
    {
        $this->resetTable();
    }

    public function updatedCurrencyFilter(): void
    {
        $this->resetTable();
    }

    public function setPaymentMethod(string $method): void
    {
        $this->paymentMethod = ($this->paymentMethod === $method) ? '' : $method;
        $this->resetTable();
    }

    public function setCurrencyFilter(string $currency): void
    {
        $this->currencyFilter = ($this->currencyFilter === $currency) ? '' : $currency;
        $this->resetTable();
    }

    /**
     * @return array<string, string>
     */
    public function getPaymentMethodOptions(): array
    {
        return [
            'credit' => __('ui.credit'),
            'cash' => __('ui.cash'),
            'transfer' => __('ui.transfer'),
            'check' => __('ui.check'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getCurrencyOptions(): array
    {
        return Trip::currencyOptions();
    }

    protected function defaultTenantCurrency(): string
    {
        return strtoupper((string) (Auth::user()?->getActiveTenant()?->currency ?: 'ILS'));
    }

    protected function displayCurrency(): string
    {
        return filled($this->currencyFilter)
            ? strtoupper((string) $this->currencyFilter)
            : $this->defaultTenantCurrency();
    }

    protected function applyTripCurrencyFilter(Builder $query, ?string $currency): Builder
    {
        if (! filled($currency)) {
            return $query;
        }

        $code = strtoupper((string) $currency);
        $default = $this->defaultTenantCurrency();

        return $query->where(function (Builder $q) use ($code, $default): void {
            $q->where('currency', $code);
            if ($code === $default) {
                $q->orWhereNull('currency');
            }
        });
    }

    protected function applyPaymentCurrencyFilter(Builder $query, ?string $currency): Builder
    {
        if (! filled($currency)) {
            return $query;
        }

        $code = strtoupper((string) $currency);
        $default = $this->defaultTenantCurrency();

        return $query->where(function (Builder $q) use ($code, $default): void {
            $q->where('payments.currency', $code)
                ->orWhere(function (Builder $inner) use ($code, $default): void {
                    $inner->whereNull('payments.currency')
                        ->whereHas('trip', function (Builder $tq) use ($code, $default): void {
                            $tq->where('currency', $code);
                            if ($code === $default) {
                                $tq->orWhereNull('currency');
                            }
                        });
                });
        });
    }

    /**
     * Breakdown of sales, collected revenue, profit, balance, and live FX conversion per currency.
     *
     * @return array<int, array{code: string, symbol: string, label: string, sales: string, collected: string, profit: string, profit_raw: float, balance: string, converted_sales: ?string, rate_label: ?string, trips_count: int}>
     */
    public function getCurrencyBreakdown(): array
    {
        $tenantId = Auth::user()->getActiveTenantId();
        $base = $this->defaultTenantCurrency();
        $baseSym = Trip::symbolForCurrency($base);
        $fx = app(ExchangeRateService::class);

        $trips = Trip::with(['payments', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('method', $this->paymentMethod)))
            ->where('status', '!=', 'cancelled')
            ->get();

        $payments = Payment::with(['trip', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('paid_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('paid_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->where('method', $this->paymentMethod))
            ->get();

        $buckets = [];
        foreach ($trips as $trip) {
            $c = $trip->resolved_currency;
            $buckets[$c] ??= ['sales' => 0.0, 'cost' => 0.0, 'collected' => 0.0, 'balance' => 0.0, 'trips_count' => 0];
            $paidInTripCurrency = 0.0;
            foreach ($trip->payments as $p) {
                $paidInTripCurrency += $fx->convert((float) $p->amount, $p->resolved_currency, $c);
            }
            $buckets[$c]['sales'] += (float) $trip->total_amount;
            $buckets[$c]['cost'] += (float) $trip->supplier_cost;
            $buckets[$c]['balance'] += max(0, round((float) $trip->total_amount - $paidInTripCurrency, 2));
            $buckets[$c]['trips_count']++;
        }

        foreach ($payments as $p) {
            $c = $p->resolved_currency;
            $buckets[$c] ??= ['sales' => 0.0, 'cost' => 0.0, 'collected' => 0.0, 'balance' => 0.0, 'trips_count' => 0];
            $buckets[$c]['collected'] += (float) $p->amount;
        }

        if (empty($buckets)) {
            $buckets[$base] = ['sales' => 0.0, 'cost' => 0.0, 'collected' => 0.0, 'balance' => 0.0, 'trips_count' => 0];
        }

        uksort($buckets, fn (string $a, string $b): int => $a === $base ? -1 : ($b === $base ? 1 : $buckets[$b]['sales'] <=> $buckets[$a]['sales']));

        $result = [];
        foreach ($buckets as $code => $data) {
            $sym = Trip::symbolForCurrency($code);
            $profit = round($data['sales'] - $data['cost'], 2);
            $convertedSales = $code !== $base
                ? '≈ ' . $baseSym . number_format($fx->convert($data['sales'], $code, $base), 0)
                : null;
            $rateLabel = $code !== $base
                ? "1 {$code} = {$baseSym}" . number_format($fx->getRate($code, $base), 2)
                : null;

            $result[] = [
                'code' => $code,
                'symbol' => $sym,
                'label' => ExchangeRateService::getLocalizedLabel($code),
                'sales' => $sym . number_format($data['sales'], 2),
                'collected' => $sym . number_format($data['collected'], 2),
                'profit_raw' => $profit,
                'profit' => $sym . number_format($profit, 2),
                'balance' => $sym . number_format($data['balance'], 2),
                'converted_sales' => $convertedSales,
                'rate_label' => $rateLabel,
                'trips_count' => $data['trips_count'],
            ];
        }

        return $result;
    }

    /**
     * Breakdown of collected payments by payment method (automatically converted to display currency).
     *
     * @return array<int, array{key: string, label: string, amount: string, amount_raw: float, count: int}>
     */
    public function getPaymentMethodBreakdown(): array
    {
        $tenantId = Auth::user()->getActiveTenantId();
        $target = $this->displayCurrency();
        $targetSym = Trip::symbolForCurrency($target);
        $fx = app(ExchangeRateService::class);

        $payments = Payment::query()
            ->with(['trip', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('paid_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('paid_at', '<=', $this->toDate));

        $this->applyPaymentCurrencyFilter($payments, $this->currencyFilter);
        $list = $payments->get();

        $byMethod = [];
        foreach ($list as $p) {
            $m = (string) $p->method;
            $amt = $fx->convert((float) $p->amount, $p->resolved_currency, $target);
            $byMethod[$m]['total'] = ($byMethod[$m]['total'] ?? 0.0) + $amt;
            $byMethod[$m]['count'] = ($byMethod[$m]['count'] ?? 0) + 1;
        }

        $result = [];
        foreach ($this->getPaymentMethodOptions() as $key => $label) {
            $row = $byMethod[$key] ?? ['total' => 0.0, 'count' => 0];
            $result[] = [
                'key' => $key,
                'label' => $label,
                'amount_raw' => (float) $row['total'],
                'amount' => $targetSym . number_format((float) $row['total'], 2),
                'count' => (int) $row['count'],
            ];
        }

        return $result;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.sales_report');
    }

    public function getTitle(): string
    {
        return __('ui.sales_report');
    }

    public static function canAccess(): bool
    {
        return Auth::user()?->hasAgentPermission(\App\Models\User::PERM_VIEW_SALES_REPORTS) ?? false;
    }

    public function getEmployeePerformance(): array
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();
        $tenantId = $user?->getActiveTenantId();

        if (! $tenantId || ! $user?->isAgencyOwner() || ! ($tenant?->canUseEmployeeReports() ?? true)) {
            return [];
        }

        $target = $this->displayCurrency();
        $targetSym = Trip::symbolForCurrency($target);
        $fx = app(ExchangeRateService::class);

        $tripsQuery = Trip::with(['payments', 'createdBy', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('method', $this->paymentMethod)))
            ->where('status', '!=', 'cancelled');

        $this->applyTripCurrencyFilter($tripsQuery, $this->currencyFilter);
        $trips = $tripsQuery->get();

        $grouped = $trips->groupBy(fn (Trip $t) => $t->created_by_user_id ?: 0);

        $rows = [];
        foreach ($grouped as $userId => $userTrips) {
            $repName = $userTrips->first()?->createdBy?->name ?? __('ui.unassigned_rep');
            $sales = 0.0;
            $cost = 0.0;
            $collected = 0.0;

            foreach ($userTrips as $t) {
                $tc = $t->resolved_currency;
                $sales += $fx->convert((float) $t->total_amount, $tc, $target);
                $cost += $fx->convert((float) $t->supplier_cost, $tc, $target);
                $payments = filled($this->paymentMethod)
                    ? $t->payments->where('method', $this->paymentMethod)
                    : $t->payments;
                foreach ($payments as $p) {
                    $collected += $fx->convert((float) $p->amount, $p->resolved_currency, $target);
                }
            }

            $profit = round($sales - $cost, 2);
            $balance = max(0, round($sales - $collected, 2));
            $rate = $sales > 0 ? (int) min(100, round(($collected / $sales) * 100)) : 100;

            $rows[] = [
                'name' => $repName,
                'trips_count' => $userTrips->count(),
                'sales_raw' => $sales,
                'sales' => $targetSym . number_format($sales, 2),
                'profit_raw' => $profit,
                'profit' => $targetSym . number_format($profit, 2),
                'collected' => $targetSym . number_format($collected, 2),
                'balance' => $targetSym . number_format($balance, 2),
                'balance_raw' => $balance,
                'rate' => $rate,
            ];
        }

        usort($rows, fn ($a, $b) => $b['sales_raw'] <=> $a['sales_raw']);

        return $rows;
    }

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->format('Y-m-d');
        $this->toDate = now()->endOfMonth()->format('Y-m-d');
    }

    protected function getHeaderActions(): array
    {
        $defaultLang = Auth::user()?->getActiveTenant()?->language ?: app()->getLocale();
        $defaultLang = in_array($defaultLang, ['he', 'ar', 'en'], true) ? $defaultLang : 'he';

        return [
            Action::make('download_pdf')
                ->label(__('ui.download_pdf'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->modalHeading(__('ui.download_sales_report_pdf_title'))
                ->modalSubmitActionLabel(__('ui.download_pdf_btn'))
                ->modalWidth('sm')
                ->form([
                    Forms\Components\Radio::make('language')
                        ->label(__('ui.choose_document_language'))
                        ->options(DownloadItineraryAction::languageOptions())
                        ->default($defaultLang)
                        ->required(),
                ])
                ->action(fn (array $data) => $this->downloadPdf($data['language'] ?? $defaultLang)),
            Action::make('download_csv')
                ->label(__('ui.download_csv'))
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->modalHeading(__('ui.download_sales_report_csv_title'))
                ->modalSubmitActionLabel(__('ui.download_csv'))
                ->modalWidth('sm')
                ->form([
                    Forms\Components\Radio::make('language')
                        ->label(__('ui.choose_document_language'))
                        ->options(DownloadItineraryAction::languageOptions())
                        ->default($defaultLang)
                        ->required(),
                ])
                ->action(fn (array $data) => $this->downloadCsv($data['language'] ?? $defaultLang)),
        ];
    }

    public function downloadPdf(?string $lang = null)
    {
        $tenant = Auth::user()->getActiveTenant();
        $tenantId = Auth::user()->getActiveTenantId();
        $overrideLang = in_array($lang, ['he', 'ar', 'en'], true) ? $lang : ($tenant?->language ?: 'he');
        $target = $this->displayCurrency();
        $fx = app(ExchangeRateService::class);

        $tripsQuery = Trip::with(['customer', 'payments', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('method', $this->paymentMethod)))
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('created_at');

        $this->applyTripCurrencyFilter($tripsQuery, $this->currencyFilter);
        $trips = $tripsQuery->get();

        $revenueQuery = Payment::with(['trip', 'tenant'])->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('paid_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('paid_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->where('method', $this->paymentMethod));

        $this->applyPaymentCurrencyFilter($revenueQuery, $this->currencyFilter);
        $payments = $revenueQuery->get();

        $totalRevenue = 0.0;
        foreach ($payments as $p) {
            $totalRevenue += $fx->convert((float) $p->amount, $p->resolved_currency, $target);
        }

        $totalSales = 0.0;
        $totalSupplierCost = 0.0;
        $totalBalance = 0.0;
        foreach ($trips as $t) {
            $tc = $t->resolved_currency;
            $s = $fx->convert((float) $t->total_amount, $tc, $target);
            $cost = $fx->convert((float) ($t->supplier_cost ?? 0), $tc, $target);
            $paid = 0.0;
            foreach ($t->payments as $p) {
                $paid += $fx->convert((float) $p->amount, $p->resolved_currency, $target);
            }
            $totalSales += $s;
            $totalSupplierCost += $cost;
            $totalBalance += max(0, round($s - $paid, 2));
        }

        $netProfit = round($totalSales - $totalSupplierCost, 2);
        $profitMargin = $totalSales > 0 ? round(($netProfit / $totalSales) * 100, 1) : 0.0;
        $tripsCount = $trips->count();
        $methodBreakdown = $this->getPaymentMethodBreakdown();

        $content = Pdf::loadView('pdf.sales-report', [
            'tenant' => $tenant,
            'trips' => $trips,
            'fromDate' => $this->fromDate,
            'toDate' => $this->toDate,
            'totalRevenue' => $totalRevenue,
            'totalSales' => $totalSales,
            'totalSupplierCost' => $totalSupplierCost,
            'netProfit' => $netProfit,
            'profitMargin' => $profitMargin,
            'totalBalance' => $totalBalance,
            'tripsCount' => $tripsCount,
            'methodBreakdown' => $methodBreakdown,
            'overrideLang' => $overrideLang,
            'reportCurrency' => $target,
        ])
            ->setPaper('a4')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->output();

        $suffix = ($this->fromDate ?: 'all') . '_' . ($this->toDate ?: 'all')
            . (filled($this->currencyFilter) ? '_' . $this->currencyFilter : '')
            . '_' . $overrideLang;

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, "sales-report-{$suffix}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function downloadCsv(?string $lang = null)
    {
        $tenantId = Auth::user()->getActiveTenantId();
        $exportLang = in_array($lang, ['he', 'ar', 'en'], true) ? $lang : app()->getLocale();
        $aviation = app(\App\Services\AviationDirectoryService::class);

        $tripsQuery = Trip::with(['customer', 'payments', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('method', $this->paymentMethod)))
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('created_at');

        $this->applyTripCurrencyFilter($tripsQuery, $this->currencyFilter);
        $trips = $tripsQuery->get();

        $suffix = ($this->fromDate ?: 'all') . '_' . ($this->toDate ?: 'all')
            . (filled($this->paymentMethod) ? '_' . $this->paymentMethod : '')
            . (filled($this->currencyFilter) ? '_' . $this->currencyFilter : '')
            . '_' . $exportLang;

        return response()->streamDownload(function () use ($trips, $exportLang, $aviation) {
            $origLocale = App::getLocale();
            App::setLocale($exportLang);

            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Hebrew/Arabic opening in Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                __('ui.customer'),
                __('ui.trip'),
                __('ui.destination'),
                __('ui.supplier_name'),
                __('ui.creation_date'),
                __('ui.start_date'),
                __('ui.currency'),
                __('ui.total_amount'),
                __('ui.supplier_cost'),
                __('ui.net_profit'),
                __('ui.paid'),
                __('ui.method'),
                __('ui.balance'),
                __('ui.status'),
            ]);

            foreach ($trips as $trip) {
                $paid = $trip->paid_amount;
                $total = (float) $trip->total_amount;
                $cost = (float) $trip->supplier_cost;
                $balance = max(0, round($total - $paid, 2));
                $methods = $trip->payments->pluck('method')->filter()->unique()
                    ->map(fn ($m) => __("ui.{$m}"))
                    ->implode(' + ');
                fputcsv($out, [
                    $trip->customer?->name ?? '',
                    $trip->title,
                    $trip->destination ? $aviation->localizeDestination($trip->destination, $exportLang) : '',
                    $trip->supplier_name ?? '',
                    $trip->created_at?->format('d/m/Y') ?? '',
                    $trip->start_date?->format('d/m/Y') ?? '',
                    $trip->resolved_currency,
                    number_format($total, 2, '.', ''),
                    number_format($cost, 2, '.', ''),
                    number_format($total - $cost, 2, '.', ''),
                    number_format($paid, 2, '.', ''),
                    $methods,
                    number_format($balance, 2, '.', ''),
                    __("ui.{$trip->status}"),
                ]);
            }

            fclose($out);
            App::setLocale($origLocale);
        }, "sales-report-{$suffix}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function getStats(): array
    {
        $tenantId = Auth::user()->getActiveTenantId();
        $target = $this->displayCurrency();
        $targetSym = Trip::symbolForCurrency($target);
        $fx = app(ExchangeRateService::class);

        // Total Revenue (Payments Collected) converted automatically to $target
        $revenueQuery = Payment::with(['trip', 'tenant'])->where('tenant_id', $tenantId);
        if ($this->fromDate) {
            $revenueQuery->whereDate('paid_at', '>=', $this->fromDate);
        }
        if ($this->toDate) {
            $revenueQuery->whereDate('paid_at', '<=', $this->toDate);
        }
        if (filled($this->paymentMethod)) {
            $revenueQuery->where('method', $this->paymentMethod);
        }
        $this->applyPaymentCurrencyFilter($revenueQuery, $this->currencyFilter);
        $payments = $revenueQuery->get();

        $totalRevenue = 0.0;
        $currenciesSeen = [];
        foreach ($payments as $p) {
            $c = $p->resolved_currency;
            $currenciesSeen[$c] = true;
            $totalRevenue += $fx->convert((float) $p->amount, $c, $target);
        }

        // Total Sales (Trip Total Amounts) converted automatically to $target
        $salesQuery = Trip::with('tenant')->where('tenant_id', $tenantId);
        if ($this->fromDate) {
            $salesQuery->whereDate('created_at', '>=', $this->fromDate);
        }
        if ($this->toDate) {
            $salesQuery->whereDate('created_at', '<=', $this->toDate);
        }
        if (filled($this->paymentMethod)) {
            $salesQuery->whereHas('payments', fn ($p) => $p->where('method', $this->paymentMethod));
        }
        $salesQuery->where('status', '!=', 'cancelled');
        $this->applyTripCurrencyFilter($salesQuery, $this->currencyFilter);
        $trips = $salesQuery->get();

        $totalSales = 0.0;
        $totalCost = 0.0;
        foreach ($trips as $t) {
            $c = $t->resolved_currency;
            $currenciesSeen[$c] = true;
            $totalSales += $fx->convert((float) $t->total_amount, $c, $target);
            $totalCost += $fx->convert((float) $t->supplier_cost, $c, $target);
        }

        $totalNetProfit = round($totalSales - $totalCost, 2);
        $avgMargin = $totalSales > 0 ? round(($totalNetProfit / $totalSales) * 100, 1) : 0.0;

        return [
            'revenue' => $targetSym . number_format($totalRevenue, 2),
            'sales' => $targetSym . number_format($totalSales, 2),
            'supplier_cost' => $targetSym . number_format($totalCost, 2),
            'net_profit' => $targetSym . number_format($totalNetProfit, 2),
            'margin' => $avgMargin,
            'trips_count' => $trips->count(),
            'display_currency' => $target,
            'is_converted' => blank($this->currencyFilter) && count($currenciesSeen) > 1,
        ];
    }

    public function table(Table $table): Table
    {
        $query = Trip::with(['payments', 'tenant'])
            ->where('tenant_id', Auth::user()->getActiveTenantId())
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate))
            ->when(filled($this->paymentMethod), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('method', $this->paymentMethod)))
            ->where('status', '!=', 'cancelled');

        $this->applyTripCurrencyFilter($query, $this->currencyFilter);

        return $table
            ->query($query)
            ->columns([
                Tables\Columns\TextColumn::make('customer.name')
                    ->label(__('ui.customer'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('destination')
                    ->label(__('ui.destination'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('ui.date_uploaded'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('ui.start_date'))
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('currency')
                    ->label(__('ui.currency'))
                    ->state(fn (Trip $record): string => $record->resolved_currency)
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label(__('ui.total_amount'))
                    ->formatStateUsing(fn ($state, Trip $record) => $record->currency_symbol . ' ' . number_format((float) $state, 2)),
                Tables\Columns\TextColumn::make('supplier_cost')
                    ->label(__('ui.supplier_cost'))
                    ->formatStateUsing(fn ($state, Trip $record) => $record->currency_symbol . ' ' . number_format((float) $state, 2))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('net_profit')
                    ->label(__('ui.net_profit'))
                    ->getStateUsing(fn (Trip $record) => $record->net_profit)
                    ->formatStateUsing(fn ($state, Trip $record) => $record->currency_symbol . ' ' . number_format((float) $state, 2))
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('paid_amount')
                    ->label(__('ui.paid'))
                    ->getStateUsing(fn (Trip $record) => $record->paid_amount)
                    ->formatStateUsing(fn ($state, Trip $record) => $record->currency_symbol . ' ' . number_format((float) $state, 2)),
                Tables\Columns\TextColumn::make('payment_methods')
                    ->label(__('ui.method'))
                    ->getStateUsing(function (Trip $record): string {
                        $methods = $record->payments->pluck('method')->filter()->unique()
                            ->map(fn ($m) => __("ui.{$m}"))
                            ->values()
                            ->all();

                        return count($methods) > 0 ? implode(' + ', $methods) : '-';
                    })
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('balance')
                    ->label(__('ui.balance'))
                    ->getStateUsing(fn (Trip $record) => $record->balance)
                    ->formatStateUsing(fn ($state, Trip $record) => $record->currency_symbol . ' ' . number_format((float) $state, 2))
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('ui.status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __("ui.{$state}"))
                    ->color(fn (string $state): string => match ($state) {
                        'quote' => 'primary',
                        'draft' => 'gray',
                        'confirmed' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function formatMoney($amount, ?string $currency = null)
    {
        $code = $currency ?: $this->defaultTenantCurrency();

        return Trip::symbolForCurrency($code) . ' ' . number_format((float) $amount, 2);
    }
}
