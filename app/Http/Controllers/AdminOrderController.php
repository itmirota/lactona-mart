<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? $request->input('end_date') : null;

        // Jika tanggal awal melewati tanggal akhir, tukar otomatis
        if ($startDate && $endDate && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $orders = Order::query()
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($query) use ($search) {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($startDate, function ($query, $date) {
                $query->whereDate('created_at', '>=', $date);
            })
            ->when($endDate, function ($query, $date) {
                $query->whereDate('created_at', '<=', $date);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $order->load([
            'items',
            'statusHistories.user',
        ]);

        $allStatuses = [
            'Menunggu Konfirmasi',
            'Diproses',
            'Dikirim',
            'Selesai',
            'Dibatalkan',
        ];

        $voucher = null;
        $voucherUsage = null;
        $voucherUsedByAnotherOrder = false;
        $voucherUsedByThisOrder = false;

        if (filled($order->voucher_code)) {
            $code = strtoupper(trim($order->voucher_code));

            $voucher = Voucher::query()
                ->whereJsonContains('codes', $code)
                ->first();

            // Satu order hanya boleh mempunyai satu catatan penggunaan.
            $voucherUsage = VoucherUsage::query()
                ->where('order_id', $order->id)
                ->first();

            $voucherUsedByThisOrder = (bool) $voucherUsage;

            // Penggunaan oleh order lain hanya memblokir tipe single.
            if ($voucher && !$voucher->isReusable()) {
                $voucherUsedByAnotherOrder = VoucherUsage::query()
                    ->where('code', $code)
                    ->where(function ($query) use ($order) {
                        $query->where('order_id', '!=', $order->id)
                            ->orWhereNull('order_id');
                    })
                    ->exists();
            }
        }

        if ($voucherUsedByAnotherOrder) {
            $availableStatuses = array_values(array_unique([
                $order->status,
                'Dibatalkan',
            ]));
        } elseif (filled($order->voucher_code) && !$voucherUsedByThisOrder) {
            // Pesanan dengan voucher harus masuk Diproses agar penggunaan tercatat.
            $availableStatuses = [
                'Menunggu Konfirmasi',
                'Diproses',
                'Dibatalkan',
            ];

            // Jika batch tidak ditemukan, atau kuota reusable habis,
            // jangan tawarkan perubahan ke Diproses.
            $canRedeem = $voucher !== null;

            if ($voucher && $voucher->isReusable() && $voucher->max_uses !== null) {
                $usedCount = $voucher->usages()
                    ->where('code', strtoupper(trim($order->voucher_code)))
                    ->count();

                $canRedeem = $usedCount < $voucher->max_uses;
            }

            if (!$canRedeem) {
                $availableStatuses = [
                    'Menunggu Konfirmasi',
                    'Dibatalkan',
                ];
            }

            if (!in_array($order->status, $availableStatuses, true)) {
                $availableStatuses[] = $order->status;
            }
        } else {
            $availableStatuses = $allStatuses;
        }

        if ($order->expires_at && $order->expires_at->isPast() && $order->status === 'Menunggu Konfirmasi') {
            $availableStatuses = ['Menunggu Konfirmasi', 'Dibatalkan'];
        }

        return view('admin.orders.show', compact(
            'order',
            'availableStatuses',
            'voucherUsage',
            'voucherUsedByAnotherOrder',
            'voucherUsedByThisOrder'
        ));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'Menunggu Konfirmasi',
                    'Diproses',
                    'Dikirim',
                    'Selesai',
                    'Dibatalkan',
                ]),
            ],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $oldStatus = $order->status;
            $newStatus = $validated['status'];

            if ($oldStatus === $newStatus) {
                return;
            }

            $allowedTransitions = [
                'Menunggu Konfirmasi' => ['Diproses', 'Dibatalkan'],
                'Diproses' => ['Dikirim', 'Dibatalkan'],
                'Dikirim' => ['Selesai', 'Dibatalkan'],
                'Selesai' => [],
                'Dibatalkan' => [],
            ];

            if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status pesanan tidak sesuai dengan alur yang diizinkan.']);
            }

            if (in_array($newStatus, ['Dikirim', 'Selesai'], true) && $oldStatus !== 'Diproses' && $oldStatus !== 'Dikirim') {
                throw ValidationException::withMessages(['status' => 'Pesanan harus masuk status Diproses terlebih dahulu.']);
            }

            if ($newStatus === 'Diproses') {
                if ($oldStatus !== 'Menunggu Konfirmasi') {
                    throw ValidationException::withMessages(['status' => 'Hanya pesanan Menunggu Konfirmasi yang dapat diproses.']);
                }

                if ($order->expires_at && $order->expires_at->isPast()) {
                    throw ValidationException::withMessages(['status' => 'Waktu konfirmasi pesanan sudah habis. Pesanan harus dibatalkan.']);
                }

                // Konversi reservasi stok menjadi pengurangan stok permanen.
                $stockReservations = DB::table('order_sku_reservations')
                    ->where('order_id', $order->id)
                    ->where('status', 'reserved')
                    ->orderBy('product_sku_id')
                    ->lockForUpdate()
                    ->get();

                if ($stockReservations->isEmpty()) {
                    throw ValidationException::withMessages(['status' => 'Reservasi stok pesanan tidak ditemukan. Pesanan tidak dapat diproses.']);
                }

                $skuIds = $stockReservations->pluck('product_sku_id')->unique()->sort()->values();

                $lockedSkus = DB::table('product_skus')
                    ->whereIn('id', $skuIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($stockReservations as $reservation) {
                    $sku = $lockedSkus->get($reservation->product_sku_id);

                    if (!$sku || !$sku->is_active || (int) $sku->stock < (int) $reservation->quantity) {
                        throw ValidationException::withMessages(['status' => 'Stok SKU tidak lagi mencukupi. Pesanan tidak dapat diproses.']);
                    }

                    DB::table('product_skus')
                        ->where('id', $sku->id)
                        ->decrement('stock', (int) $reservation->quantity);
                }

                DB::table('order_sku_reservations')
                    ->where('order_id', $order->id)
                    ->where('status', 'reserved')
                    ->update([
                        'status' => 'consumed',
                        'updated_at' => now(),
                    ]);

                // Konversi reservasi voucher menjadi VoucherUsage permanen.
                $code = filled($order->voucher_code)
                    ? strtoupper(trim($order->voucher_code))
                    : null;

                if ($code) {
                    $voucher = Voucher::query()
                        ->whereJsonContains('codes', $code)
                        ->lockForUpdate()
                        ->first();

                    $voucherReservation = DB::table('voucher_reservations')
                        ->where('order_id', $order->id)
                        ->where('code', $code)
                        ->where('status', 'reserved')
                        ->lockForUpdate()
                        ->first();

                    if (!$voucher || !$voucherReservation) {
                        throw ValidationException::withMessages(['status' => 'Reservasi voucher tidak ditemukan atau voucher sudah tidak tersedia.']);
                    }

                    $existingUsage = VoucherUsage::query()
                        ->where('order_id', $order->id)
                        ->first();

                    if (!$existingUsage) {
                        if (!$voucher->isReusable()) {
                            $usedByAnotherOrder = VoucherUsage::query()
                                ->where('code', $code)
                                ->where(function ($query) use ($order) {
                                    $query->where('order_id', '!=', $order->id)
                                        ->orWhereNull('order_id');
                                })
                                ->exists();

                            if ($usedByAnotherOrder) {
                                throw ValidationException::withMessages(['status' => 'Kode voucher sudah digunakan oleh pesanan lain.']);
                            }
                        } elseif ($voucher->max_uses !== null) {
                            $usedCount = VoucherUsage::query()
                                ->where('voucher_id', $voucher->id)
                                ->where('code', $code)
                                ->count();

                            $activeReservations = DB::table('voucher_reservations')
                                ->where('voucher_id', $voucher->id)
                                ->where('code', $code)
                                ->where('status', 'reserved')
                                ->count();

                            if ($usedCount + $activeReservations > $voucher->max_uses) {
                                throw ValidationException::withMessages(['status' => 'Kuota voucher tidak mencukupi untuk pesanan ini.']);
                            }
                        }

                        VoucherUsage::create([
                            'voucher_id' => $voucher->id,
                            'code' => $code,
                            'order_id' => $order->id,
                            'redeemed_at' => now(),
                        ]);
                    }

                    DB::table('voucher_reservations')
                        ->where('id', $voucherReservation->id)
                        ->update([
                            'status' => 'consumed',
                            'updated_at' => now(),
                        ]);
                }
            }

            // Pembatalan sebelum Diproses melepaskan semua reservasi.
            if ($newStatus === 'Dibatalkan' && $oldStatus === 'Menunggu Konfirmasi') {
                DB::table('order_sku_reservations')
                    ->where('order_id', $order->id)
                    ->where('status', 'reserved')
                    ->update([
                        'status' => 'released',
                        'updated_at' => now(),
                    ]);

                DB::table('voucher_reservations')
                    ->where('order_id', $order->id)
                    ->where('status', 'reserved')
                    ->update([
                        'status' => 'released',
                        'updated_at' => now(),
                    ]);
            }

            $order->update(['status' => $newStatus]);

            ActivityLogger::log(
                'updated',
                'Pesanan',
                "Mengubah status pesanan {$order->order_number} dari {$oldStatus} menjadi {$newStatus}",
                $order,
                [
                    'old' => ['status' => $oldStatus],
                    'new' => ['status' => $newStatus],
                ]
            );

            $order->statusHistories()->create([
                'user_id' => Auth::id(),
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ]);
        });

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function destroy(Order $order)
    {
        DB::transaction(function () use ($order) {
            DB::table('order_sku_reservations')
                ->where('order_id', $order->id)
                ->where('status', 'reserved')
                ->update(['status' => 'released', 'updated_at' => now()]);

            DB::table('voucher_reservations')
                ->where('order_id', $order->id)
                ->where('status', 'reserved')
                ->update(['status' => 'released', 'updated_at' => now()]);

            ActivityLogger::log(
                'deleted',
                'Pesanan',
                "Menghapus pesanan {$order->order_number}",
                $order,
                [
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                ]
            );

            $order->delete();
        });

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Pesanan berhasil dihapus.');
    }
}
