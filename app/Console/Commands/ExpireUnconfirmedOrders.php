<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireUnconfirmedOrders extends Command
{
    protected $signature = 'orders:expire-unconfirmed';

    protected $description = 'Membatalkan pesanan yang belum dikonfirmasi setelah 4 jam dan melepas reservasinya.';

    public function handle(): int
    {
        $expiredIds = Order::query()
            ->where('status', 'Menunggu Konfirmasi')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->pluck('id');

        $expiredCount = 0;

        foreach ($expiredIds as $orderId) {
            DB::transaction(function () use ($orderId, &$expiredCount) {
                $order = Order::query()->lockForUpdate()->find($orderId);

                if (!$order || $order->status !== 'Menunggu Konfirmasi'
                    || !$order->expires_at || $order->expires_at->isFuture()) {
                    return;
                }

                DB::table('order_sku_reservations')
                    ->where('order_id', $order->id)
                    ->where('status', 'reserved')
                    ->update(['status' => 'released', 'updated_at' => now()]);

                DB::table('voucher_reservations')
                    ->where('order_id', $order->id)
                    ->where('status', 'reserved')
                    ->update(['status' => 'released', 'updated_at' => now()]);

                $oldStatus = $order->status;
                $order->update(['status' => 'Dibatalkan']);
                $order->statusHistories()->create([
                    'user_id' => null,
                    'old_status' => $oldStatus,
                    'new_status' => 'Dibatalkan',
                ]);

                $expiredCount++;
            });
        }

        $this->info("Berhasil membatalkan {$expiredCount} pesanan kedaluwarsa.");
        return self::SUCCESS;
    }
}
