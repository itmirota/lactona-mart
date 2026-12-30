<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CategoryProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\AdminDashboardNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    private const SALES_STATUSES = ['Diproses', 'Dikirim', 'Selesai'];

    private const ORDER_STATUSES = [
        'Menunggu Konfirmasi' => [
            'tone' => 'amber',
        ],
        'Diproses' => [
            'tone' => 'violet',
        ],
        'Dikirim' => [
            'tone' => 'blue',
        ],
        'Selesai' => [
            'tone' => 'emerald',
        ],
        'Dibatalkan' => [
            'tone' => 'rose',
        ],
    ];

    public function __construct(private readonly AdminDashboardNotificationService $dashboardNotifications) {}

    public function index(Request $request): View
    {
        $this->dashboardNotifications->synchronizeAlerts();

        $periodOptions = [
            'today' => 'Hari ini',
            '7days' => '7 hari',
            '30days' => '30 hari terakhir',
            'month' => 'Bulan ini',
            'year' => 'Tahun ini',
        ];
        $requestedPeriod = $request->query('period', '30days');
        $period = is_string($requestedPeriod)
            && ($requestedPeriod === 'custom' || array_key_exists($requestedPeriod, $periodOptions))
            ? $requestedPeriod
            : '30days';
        $startDateValue = today()->subDays(29)->toDateString();
        $endDateValue = today()->toDateString();

        if ($period === 'custom') {
            $validatedDates = $request->validate([
                'start_date' => [
                    'required',
                    'date_format:Y-m-d',
                    'before_or_equal:end_date',
                ],
                'end_date' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:start_date',
                    'before_or_equal:today',
                ],
            ]);
            $startDateValue = $validatedDates['start_date'];
            $endDateValue = $validatedDates['end_date'];
            $periodStart = Carbon::parse($startDateValue)->startOfDay();
            $periodEnd = Carbon::parse($endDateValue)->endOfDay();
            $periodLabel = $periodStart->locale('id')->translatedFormat('d M Y')
                .' – '.$periodEnd->locale('id')->translatedFormat('d M Y');
        } else {
            $periodLabel = $periodOptions[$period];
            [$periodStart, $periodEnd] = $this->periodRange($period);
        }

        [$previousPeriodStart, $previousPeriodEnd] = $this->previousPeriodRange(
            $period,
            $periodStart,
            $periodEnd
        );
        $comparisonPeriodLabel = $this->comparisonPeriodLabel(
            $period,
            $periodStart,
            $periodEnd
        );
        $ordersInPeriod = Order::query()
            ->whereBetween('created_at', [$periodStart, $periodEnd]);
        $totalSales = (int) round((float) (clone $ordersInPeriod)
            ->whereIn('status', self::SALES_STATUSES)
            ->sum('total_amount'));
        $previousSales = (int) round((float) $this->salesOrders(
            $previousPeriodStart,
            $previousPeriodEnd
        )->sum('total_amount'));
        $salesComparison = $this->salesComparison($totalSales, $previousSales, $comparisonPeriodLabel);
        $totalOrders = (clone $ordersInPeriod)->count();
        $totalSoldUnits = (int) OrderItem::query()
            ->whereHas('order', function (Builder $query) use ($periodStart, $periodEnd): void {
                $query
                    ->whereIn('status', self::SALES_STATUSES)
                    ->whereBetween('created_at', [$periodStart, $periodEnd]);
            })
            ->sum('quantity');
        $totalCustomers = (clone $ordersInPeriod)
            ->where('status', '!=', 'Dibatalkan')
            ->distinct()
            ->count('customer_phone');
        $ordersUrl = $request->user()->can('orders.manage')
            ? route('admin.orders.index')
            : null;
        $productsUrl = $request->user()->can('products.manage')
            ? route('admin.products.index')
            : $ordersUrl;

        $dashboardStats = [
            [
                'label' => 'Total Penjualan',
                'value' => 'Rp '.number_format($totalSales, 0, ',', '.'),
                'note' => 'Pesanan terkonfirmasi · '.$periodLabel,
                'icon' => 'wallet',
                'tone' => 'emerald',
                'url' => $ordersUrl,
                'comparison' => $salesComparison,
            ],
            [
                'label' => 'Total Pesanan',
                'value' => number_format($totalOrders),
                'note' => 'Semua status · '.$periodLabel,
                'icon' => 'shopping-bag',
                'tone' => 'blue',
                'url' => $ordersUrl,
            ],
            [
                'label' => 'Produk Terjual',
                'value' => number_format($totalSoldUnits),
                'note' => 'Unit pada pesanan terkonfirmasi',
                'icon' => 'package',
                'tone' => 'violet',
                'url' => $productsUrl,
            ],
            [
                'label' => 'Total Pelanggan',
                'value' => number_format($totalCustomers),
                'note' => 'Pelanggan unik · '.$periodLabel,
                'icon' => 'users',
                'tone' => 'amber',
                'url' => $ordersUrl,
            ],
        ];

        $orderStatusCounts = (clone $ordersInPeriod)
            ->select('status')
            ->selectRaw('COUNT(*) as status_count')
            ->groupBy('status')
            ->pluck('status_count', 'status');
        $orderStatuses = collect(self::ORDER_STATUSES)
            ->map(function (array $style, string $status) use ($orderStatusCounts, $totalOrders): array {
                $count = (int) ($orderStatusCounts[$status] ?? 0);

                return [
                    ...$style,
                    'label' => $status,
                    'count' => $count,
                    'percentage' => $totalOrders > 0
                        ? round(($count / $totalOrders) * 100, 2)
                        : 0,
                ];
            })
            ->values()
            ->all();

        $salesBars = $this->compareSalesBars(
            $this->salesBars($period, $periodStart, $periodEnd),
            $this->salesBars($period, $previousPeriodStart, $previousPeriodEnd)
        );
        $topProducts = $this->topProducts($periodStart, $periodEnd);

        $stockSummary = $request->user()->can('products.manage')
            ? $this->dashboardNotifications->criticalStockSummary()
            : ['count' => 0, 'items' => []];
        $stockAlerts = collect($stockSummary['items']);
        $stockAlertCount = $stockSummary['count'];
        $liveDashboardData = $this->dashboardNotifications->dashboardSnapshot($request->user(), $totalOrders);

        $recentOrders = [];

        if ($request->user()->can('orders.manage')) {
            $recentOrders = Order::query()
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'code' => $order->order_number,
                    'customer' => $order->customer_name,
                    'date' => $order->created_at?->locale('id')->translatedFormat('d M Y'),
                    'total' => 'Rp '.number_format((int) round((float) $order->total_amount), 0, ',', '.'),
                    'status' => $order->status,
                    'tone' => self::ORDER_STATUSES[$order->status]['tone'] ?? 'slate',
                ])
                ->all();
        }

        $recentActivities = [];

        if ($request->user()->can('activity-logs.view')) {
            $recentActivities = ActivityLog::query()
                ->with('user')
                ->latest()
                ->limit(5)
                ->get()
                ->map(function (ActivityLog $activity): array {
                    $actionLabel = match ($activity->action) {
                        'created' => 'ditambahkan',
                        'updated' => 'diperbarui',
                        'deleted' => 'dihapus',
                        default => $activity->action,
                    };
                    $icon = match (mb_strtolower($activity->module)) {
                        'produk' => 'package',
                        'pesanan' => 'shopping-bag',
                        'voucher', 'diskon' => 'ticket',
                        default => 'boxes',
                    };
                    $detail = $activity->description;

                    if ($activity->user) {
                        $detail .= ' · oleh '.$activity->user->name;
                    }

                    return [
                        'title' => $activity->module.' '.$actionLabel,
                        'detail' => $detail,
                        'time' => $activity->created_at?->locale('id')->diffForHumans() ?? '',
                        'icon' => $icon,
                        'tone' => 'slate',
                    ];
                })
                ->all();
        }

        return view('admin.dashboard', [
            'dashboardStats' => $dashboardStats,
            'salesBars' => $salesBars,
            'orderStatuses' => $orderStatuses,
            'topProducts' => $topProducts,
            'stockAlerts' => $stockAlerts,
            'stockAlertCount' => $stockAlertCount,
            'lowStockThreshold' => max(0, (int) config('admin.low_stock_threshold', 10)),
            'liveDashboardData' => $liveDashboardData,
            'recentOrders' => $recentOrders,
            'recentActivities' => $recentActivities,
            'periodOptions' => $periodOptions,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'comparisonPeriodLabel' => $comparisonPeriodLabel,
            'startDateValue' => $startDateValue,
            'endDateValue' => $endDateValue,
            'totalSales' => $totalSales,
            'previousSales' => $previousSales,
            'totalOrders' => $totalOrders,
            'totalProducts' => Product::query()->count(),
            'totalCategories' => CategoryProduct::query()->count(),
            'activeProducts' => Product::query()->where('is_active', true)->count(),
            'inactiveProducts' => Product::query()->where('is_active', false)->count(),
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periodRange(string $period): array
    {
        $end = now();

        $start = match ($period) {
            'today' => $end->copy()->startOfDay(),
            '7days' => $end->copy()->subDays(6)->startOfDay(),
            'month' => $end->copy()->startOfMonth(),
            'year' => $end->copy()->startOfYear(),
            default => $end->copy()->subDays(29)->startOfDay(),
        };

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function previousPeriodRange(string $period, Carbon $start, Carbon $end): array
    {
        return match ($period) {
            'today' => [$start->copy()->subDay(), $end->copy()->subDay()],
            '7days' => [$start->copy()->subDays(7), $end->copy()->subDays(7)],
            '30days' => [$start->copy()->subDays(30), $end->copy()->subDays(30)],
            'month' => [
                $start->copy()->subMonthNoOverflow(),
                $end->copy()->subMonthNoOverflow(),
            ],
            'year' => [
                $start->copy()->subYearNoOverflow(),
                $end->copy()->subYearNoOverflow(),
            ],
            'custom' => [
                $start->copy()->subDays(
                    (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1
                ),
                $start->copy()->subSecond(),
            ],
            default => [$start, $end],
        };
    }

    private function comparisonPeriodLabel(string $period, Carbon $start, Carbon $end): string
    {
        return match ($period) {
            'today' => 'dibanding kemarin sampai waktu yang sama',
            '7days' => 'dibanding 7 hari sebelumnya',
            '30days' => 'dibanding 30 hari sebelumnya',
            'month' => 'dibanding bulan sebelumnya sampai tanggal yang sama',
            'year' => 'dibanding tahun sebelumnya sampai tanggal yang sama',
            'custom' => 'dibanding '.((int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1)
                .' hari sebelumnya',
            default => 'dibanding periode sebelumnya',
        };
    }

    /**
     * @return array{direction: string, label: string, amount: string, period: string}
     */
    private function salesComparison(int $currentSales, int $previousSales, string $periodLabel): array
    {
        $difference = $currentSales - $previousSales;
        $direction = match (true) {
            $difference > 0 => 'up',
            $difference < 0 => 'down',
            default => 'flat',
        };
        $percentage = $previousSales > 0
            ? number_format((abs($difference) / $previousSales) * 100, 1, ',', '.').'%'
            : null;
        $label = match ($direction) {
            'up' => $percentage === null ? 'Mulai ada penjualan' : 'Naik '.$percentage,
            'down' => 'Turun '.$percentage,
            default => 'Stabil',
        };
        $amountSign = match (true) {
            $difference > 0 => '+',
            $difference < 0 => '-',
            default => '',
        };

        return [
            'direction' => $direction,
            'label' => $label,
            'amount' => $amountSign.'Rp '.number_format(abs($difference), 0, ',', '.'),
            'period' => $periodLabel,
        ];
    }

    /**
     * @return Collection<int, array{day: string, range: string, total: int, height: int}>
     */
    private function salesBars(string $period, Carbon $start, Carbon $end): Collection
    {
        if ($period === 'today') {
            $hourTotals = $this->salesOrders($start, $end)
                ->selectRaw('HOUR(created_at) as sales_hour')
                ->selectRaw('SUM(total_amount) as sales_total')
                ->groupBy('sales_hour')
                ->pluck('sales_total', 'sales_hour');
            $buckets = [];

            for ($bucketIndex = 0; $bucketIndex < 6; $bucketIndex++) {
                $startHour = $bucketIndex * 4;
                $endHour = $startHour + 3;
                $currentHour = (int) $end->format('G');
                $total = 0;

                for ($hour = $startHour; $hour <= $endHour; $hour++) {
                    $total += (float) ($hourTotals[$hour] ?? 0);
                }

                $buckets[] = [
                    'day' => sprintf('%02d–%02d', $startHour, $endHour),
                    'total' => $total,
                    'range' => $start->locale('id')->translatedFormat('d M Y')
                        .' · '.($startHour > $currentHour
                            ? 'belum berjalan'
                            : sprintf(
                                '%02d:00–%s',
                                $startHour,
                                $endHour >= $currentHour
                                    ? $end->format('H:i')
                                    : sprintf('%02d:59', $endHour)
                            )),
                ];
            }

            return $this->scaleSalesBars($buckets);
        }

        if ($period === 'year') {
            $monthTotals = $this->salesOrders($start, $end)
                ->selectRaw('MONTH(created_at) as sales_month')
                ->selectRaw('SUM(total_amount) as sales_total')
                ->groupBy('sales_month')
                ->pluck('sales_total', 'sales_month');
            $buckets = [];

            for ($month = 1; $month <= 12; $month++) {
                $buckets[] = [
                    'day' => Carbon::createFromDate($start->year, $month, 1)
                        ->locale('id')
                        ->translatedFormat('M'),
                    'total' => (float) ($monthTotals[$month] ?? 0),
                    'range' => Carbon::createFromDate($start->year, $month, 1)
                        ->locale('id')
                        ->translatedFormat('F Y'),
                ];
            }

            return $this->scaleSalesBars($buckets);
        }

        $dailyTotals = $this->salesOrders($start, $end)
            ->selectRaw('DATE(created_at) as sales_date')
            ->selectRaw('SUM(total_amount) as sales_total')
            ->groupBy('sales_date')
            ->pluck('sales_total', 'sales_date');
        $startDay = $start->copy()->startOfDay();
        $dayCount = max(1, (int) $startDay->diffInDays($end->copy()->startOfDay()) + 1);
        $bucketCount = $period === 'month'
            ? $dayCount
            : ($period === '7days' ? min(7, $dayCount) : min(6, $dayCount));
        $buckets = [];

        for ($bucketIndex = 0; $bucketIndex < $bucketCount; $bucketIndex++) {
            $firstOffset = intdiv($bucketIndex * $dayCount, $bucketCount);
            $lastOffset = intdiv((($bucketIndex + 1) * $dayCount) - 1, $bucketCount);
            $bucketStart = $startDay->copy()->addDays($firstOffset);
            $bucketEnd = $startDay->copy()->addDays($lastOffset);
            $total = 0;

            for ($dayOffset = $firstOffset; $dayOffset <= $lastOffset; $dayOffset++) {
                $date = $startDay->copy()->addDays($dayOffset)->toDateString();
                $total += (float) ($dailyTotals[$date] ?? 0);
            }

            $buckets[] = [
                'day' => $period === '7days'
                    ? $bucketStart->locale('id')->translatedFormat('D')
                    : $bucketStart->locale('id')->translatedFormat('d M'),
                'total' => $total,
                'range' => $firstOffset === $lastOffset
                    ? $bucketStart->locale('id')->translatedFormat('d M Y')
                    : $bucketStart->locale('id')->translatedFormat('d M')
                        .' – '.$bucketEnd->locale('id')->translatedFormat('d M Y'),
            ];
        }

        return $this->scaleSalesBars($buckets);
    }

    /**
     * @param  Collection<int, array{day: string, range: string, total: int, height: int}>  $currentBars
     * @param  Collection<int, array{day: string, range: string, total: int, height: int}>  $previousBars
     * @return Collection<int, array{label: string, range: string, previous_label: string, previous_range: string, current: int, previous: int, current_height: int, previous_height: int}>
     */
    private function compareSalesBars(Collection $currentBars, Collection $previousBars): Collection
    {
        $currentBars = $currentBars->values();
        $previousBars = $previousBars->values();
        $maximum = max([
            0,
            ...$currentBars->pluck('total')->all(),
            ...$previousBars->pluck('total')->all(),
        ]);

        return $currentBars->map(function (array $bar, int $index) use ($previousBars, $maximum): array {
            $previousBar = $previousBars->get($index, [
                'day' => '—',
                'range' => 'tanggal tidak tersedia',
                'total' => 0,
            ]);
            $currentTotal = (int) $bar['total'];
            $previousTotal = (int) $previousBar['total'];

            return [
                'label' => $bar['day'],
                'range' => $bar['range'],
                'previous_label' => $previousBar['day'],
                'previous_range' => $previousBar['range'],
                'current' => $currentTotal,
                'previous' => $previousTotal,
                'current_height' => $maximum > 0 && $currentTotal > 0
                    ? max(4, (int) round(($currentTotal / $maximum) * 100))
                    : 0,
                'previous_height' => $maximum > 0 && $previousTotal > 0
                    ? max(4, (int) round(($previousTotal / $maximum) * 100))
                    : 0,
            ];
        });
    }

    /**
     * @return Builder<Order>
     */
    private function salesOrders(Carbon $start, Carbon $end): Builder
    {
        return Order::query()
            ->whereIn('status', self::SALES_STATUSES)
            ->whereBetween('created_at', [$start, $end]);
    }

    /**
     * @param  array<int, array{day: string, total: int|float, range: string}>  $buckets
     * @return Collection<int, array{day: string, range: string, total: int, height: int}>
     */
    private function scaleSalesBars(array $buckets): Collection
    {
        $maximum = max([0, ...array_column($buckets, 'total')]);

        return collect($buckets)
            ->map(fn (array $bucket): array => [
                'day' => $bucket['day'],
                'range' => $bucket['range'],
                'total' => (int) round((float) $bucket['total']),
                'height' => $maximum > 0
                    ? max(5, (int) round(((float) $bucket['total'] / $maximum) * 100))
                    : 0,
            ]);
    }

    /**
     * @return Collection<int, array{name: string, category: string, sold: int, width: int}>
     */
    private function topProducts(Carbon $start, Carbon $end): Collection
    {
        $products = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('category_product', 'category_product.id', '=', 'products.category_id')
            ->whereIn('orders.status', self::SALES_STATUSES)
            ->whereBetween('orders.created_at', [$start, $end])
            ->select('order_items.product_name')
            ->selectRaw('COALESCE(category_product.name, ?) as category', ['Kategori tidak tersedia'])
            ->selectRaw('SUM(order_items.quantity) as sold')
            ->groupBy('order_items.product_id', 'order_items.product_name', 'category_product.name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();
        $maximumSold = max(1, (int) $products->max(fn (OrderItem $item): int => (int) $item->sold));

        return $products->map(fn (OrderItem $item): array => [
            'name' => $item->product_name,
            'category' => $item->category,
            'sold' => (int) $item->sold,
            'width' => max(6, (int) round(((int) $item->sold / $maximumSold) * 100)),
        ]);
    }
}
