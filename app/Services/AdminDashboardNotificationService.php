<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductDiscount;
use App\Models\ProductSku;
use App\Models\ProductSkuOption;
use App\Models\User;
use App\Notifications\AdminDashboardNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class AdminDashboardNotificationService
{
    private const STOCK_ALERT_TYPE = 'stock_critical';

    private const VOUCHER_ALERT_TYPE = 'voucher_expiring';

    public function notifyNewOrder(Order $order): void
    {
        $recipients = User::query()
            ->where('is_active', true)
            ->permission('orders.manage')
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $total = (int) round((float) $order->total_amount);

        Notification::send($recipients, new AdminDashboardNotification([
            'kind' => 'new_order',
            'title' => 'Pesanan baru '.$order->order_number,
            'message' => $order->customer_name.' membuat pesanan '.$order->order_number
                .' dengan total Rp '.number_format($total, 0, ',', '.').'.',
            'url' => route('admin.orders.show', $order),
            'order_number' => $order->order_number,
            'customer_name' => $order->customer_name,
            'total_amount' => $total,
            'alert_key' => 'order:'.$order->id,
        ]));
    }

    public function synchronizeAlerts(): void
    {
        $this->synchronizeCriticalStockAlerts();
        $this->synchronizeVoucherExpiryAlerts();
    }

    /**
     * @return array{count: int, items: array<int, array{sku_id: int, name: string, stock: int, status: string, tone: string, threshold: int}>}
     */
    public function criticalStockSummary(): array
    {
        $threshold = $this->lowStockThreshold();
        $skus = $this->criticalStockSkus($threshold);

        return [
            'count' => $skus->count(),
            'items' => $skus
                ->map(fn (ProductSku $sku): array => $this->stockAlertItem($sku, $threshold))
                ->all(),
        ];
    }

    /**
     * @return array{totalOrders: int, totalOrdersFormatted: string, unreadCount: int, notifications: array<int, array{id: string, kind: string, title: string, message: string, url: ?string, time: string}>, stockAlertCount: int, stockAlerts: array<int, array{sku_id: int, name: string, stock: int, status: string, tone: string, threshold: int}>}
     */
    public function dashboardSnapshot(User $user, int $totalOrders): array
    {
        $unreadNotifications = $user->unreadNotifications()
            ->where('type', AdminDashboardNotification::class);
        $notifications = (clone $unreadNotifications)
            ->latest()
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'kind' => (string) ($notification->data['kind'] ?? 'general'),
                'title' => (string) ($notification->data['title'] ?? 'Notifikasi'),
                'message' => (string) ($notification->data['message'] ?? ''),
                'url' => isset($notification->data['url']) ? (string) $notification->data['url'] : null,
                'time' => $notification->created_at?->locale('id')->diffForHumans() ?? '',
            ])
            ->all();
        $stockSummary = $user->can('products.manage')
            ? $this->criticalStockSummary()
            : ['count' => 0, 'items' => []];

        return [
            'totalOrders' => $totalOrders,
            'totalOrdersFormatted' => number_format($totalOrders),
            'unreadCount' => (clone $unreadNotifications)->count(),
            'notifications' => $notifications,
            'stockAlertCount' => $stockSummary['count'],
            'stockAlerts' => $stockSummary['items'],
        ];
    }

    /** @return Collection<int, ProductSku> */
    private function criticalStockSkus(int $threshold): Collection
    {
        $reservedStock = DB::table('order_sku_reservations')
            ->select('product_sku_id')
            ->selectRaw('SUM(quantity) as reserved_quantity')
            ->where('status', 'reserved')
            ->groupBy('product_sku_id');

        return ProductSku::query()
            ->leftJoinSub(
                $reservedStock,
                'reserved_sku_stock',
                fn (JoinClause $join): JoinClause => $join->on(
                    'product_skus.id',
                    '=',
                    'reserved_sku_stock.product_sku_id'
                )
            )
            ->select('product_skus.*')
            ->selectRaw('GREATEST(product_skus.stock - COALESCE(reserved_sku_stock.reserved_quantity, 0), 0) as available_stock')
            ->where('product_skus.is_active', true)
            ->whereRaw(
                'product_skus.stock - COALESCE(reserved_sku_stock.reserved_quantity, 0) <= ?',
                [$threshold]
            )
            ->whereHas('product', fn (Builder $query): Builder => $query->where('is_active', true))
            ->with(['product', 'options.variantType', 'options.variant'])
            ->orderBy('available_stock')
            ->orderBy('product_skus.updated_at')
            ->get();
    }

    private function synchronizeCriticalStockAlerts(): void
    {
        $threshold = $this->lowStockThreshold();
        $criticalSkus = $this->criticalStockSkus($threshold);
        $skuIds = $criticalSkus->modelKeys();
        $recipients = User::query()
            ->where('is_active', true)
            ->permission('products.manage')
            ->get();

        DB::transaction(function () use ($criticalSkus, $skuIds, $recipients, $threshold): void {
            $resolvedStates = DB::table('admin_dashboard_alert_states')
                ->where('alert_type', self::STOCK_ALERT_TYPE)
                ->where('is_active', true);

            if ($skuIds !== []) {
                $resolvedStates->whereNotIn('subject_key', array_map('strval', $skuIds));
            }

            $resolvedStates->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
            $this->markResolvedNotificationsAsRead(
                'stock_critical',
                array_map(fn (int|string $skuId): string => 'stock:'.$skuId, $skuIds)
            );

            foreach ($criticalSkus as $sku) {
                $subjectKey = (string) $sku->getKey();
                $now = now();

                DB::table('admin_dashboard_alert_states')->insertOrIgnore([
                    'alert_type' => self::STOCK_ALERT_TYPE,
                    'subject_key' => $subjectKey,
                    'is_active' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $state = DB::table('admin_dashboard_alert_states')
                    ->where('alert_type', self::STOCK_ALERT_TYPE)
                    ->where('subject_key', $subjectKey)
                    ->lockForUpdate()
                    ->first();

                if ($state?->is_active || $recipients->isEmpty()) {
                    continue;
                }

                $item = $this->stockAlertItem($sku, $threshold);
                Notification::send($recipients, new AdminDashboardNotification([
                    'kind' => 'stock_critical',
                    'title' => 'Stok kritis: '.$item['name'],
                    'message' => $item['name'].' tersisa '.$item['stock'].' unit; batas minimum '
                        .$threshold.' unit.',
                    'url' => route('admin.products.edit', $sku->product_id),
                    'sku_id' => (int) $sku->getKey(),
                    'available_stock' => $item['stock'],
                    'threshold' => $threshold,
                    'alert_key' => 'stock:'.$subjectKey,
                ]));

                DB::table('admin_dashboard_alert_states')
                    ->where('alert_type', self::STOCK_ALERT_TYPE)
                    ->where('subject_key', $subjectKey)
                    ->update([
                        'is_active' => true,
                        'notified_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    private function synchronizeVoucherExpiryAlerts(): void
    {
        $now = now();
        $vouchersEndingSoon = ProductDiscount::query()
            ->where('promotion_type', 'voucher')
            ->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', $now)
            ->where('ends_at', '<=', $now->copy()->addDays(3))
            ->whereHas('voucher')
            ->with('voucher')
            ->get();
        $alerts = $vouchersEndingSoon
            ->map(function (ProductDiscount $discount): ?array {
                $voucher = $discount->voucher;
                $code = $voucher?->codes[0] ?? null;

                if (! $voucher || ! is_string($code) || trim($code) === '' || ! $discount->ends_at) {
                    return null;
                }

                $subjectKey = $discount->id.':'.$discount->ends_at->utc()->format('YmdHis');
                $voucherName = $discount->promotion_name ?: $voucher->event_name;
                $expiryDate = $discount->ends_at->locale('id')->translatedFormat('d M Y, H:i');

                return [
                    'subject_key' => $subjectKey,
                    'payload' => [
                        'kind' => 'voucher_expiring',
                        'title' => 'Voucher segera berakhir',
                        'message' => $voucherName.' ('.$code.') berakhir '.$expiryDate.'.',
                        'url' => route('admin.vouchers.index'),
                        'voucher_name' => $voucherName,
                        'voucher_code' => $code,
                        'ends_at' => $discount->ends_at->toIso8601String(),
                        'alert_key' => 'voucher:'.$subjectKey,
                    ],
                ];
            })
            ->filter()
            ->values();
        $subjectKeys = $alerts->pluck('subject_key')->all();
        $recipients = User::query()
            ->where('is_active', true)
            ->permission('vouchers.manage')
            ->get();

        DB::transaction(function () use ($alerts, $subjectKeys, $recipients): void {
            $resolvedStates = DB::table('admin_dashboard_alert_states')
                ->where('alert_type', self::VOUCHER_ALERT_TYPE)
                ->where('is_active', true);

            if ($subjectKeys !== []) {
                $resolvedStates->whereNotIn('subject_key', $subjectKeys);
            }

            $resolvedStates->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
            $this->markResolvedNotificationsAsRead(
                'voucher_expiring',
                array_map(fn (string $subjectKey): string => 'voucher:'.$subjectKey, $subjectKeys)
            );

            foreach ($alerts as $alert) {
                if ($recipients->isEmpty()) {
                    continue;
                }

                $now = now();
                DB::table('admin_dashboard_alert_states')->insertOrIgnore([
                    'alert_type' => self::VOUCHER_ALERT_TYPE,
                    'subject_key' => $alert['subject_key'],
                    'is_active' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $state = DB::table('admin_dashboard_alert_states')
                    ->where('alert_type', self::VOUCHER_ALERT_TYPE)
                    ->where('subject_key', $alert['subject_key'])
                    ->lockForUpdate()
                    ->first();

                if ($state?->is_active) {
                    continue;
                }

                Notification::send($recipients, new AdminDashboardNotification($alert['payload']));

                DB::table('admin_dashboard_alert_states')
                    ->where('alert_type', self::VOUCHER_ALERT_TYPE)
                    ->where('subject_key', $alert['subject_key'])
                    ->update([
                        'is_active' => true,
                        'notified_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    /** @return array{sku_id: int, name: string, stock: int, status: string, tone: string, threshold: int} */
    private function stockAlertItem(ProductSku $sku, int $threshold): array
    {
        $variantLabel = $sku->options
            ->map(fn (ProductSkuOption $option): string => trim(
                ($option->variantType?->name ?? '').': '.($option->variant?->name ?? '')
            ))
            ->filter(fn (string $label): bool => $label !== ':')
            ->implode(' / ');
        $name = $sku->product?->name ?? 'Produk';

        if ($variantLabel !== '') {
            $name .= ' · '.$variantLabel;
        }

        $stock = max(0, (int) $sku->available_stock);

        return [
            'sku_id' => (int) $sku->getKey(),
            'name' => $name,
            'stock' => $stock,
            'status' => $stock === 0 ? 'Stok habis' : 'Stok menipis',
            'tone' => $stock === 0 ? 'rose' : 'amber',
            'threshold' => $threshold,
        ];
    }

    private function lowStockThreshold(): int
    {
        return max(0, (int) config('admin.low_stock_threshold', 10));
    }

    /** @param array<int, string> $activeAlertKeys */
    private function markResolvedNotificationsAsRead(string $kind, array $activeAlertKeys): void
    {
        $notifications = DB::table('notifications')
            ->where('type', AdminDashboardNotification::class)
            ->whereNull('read_at')
            ->where('data->kind', $kind);

        if ($activeAlertKeys !== []) {
            $notifications->whereNotIn('data->alert_key', $activeAlertKeys);
        }

        $notifications->update([
            'read_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
