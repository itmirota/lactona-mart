<?php

namespace App\Http\Controllers;

use App\Models\ShippingCourier;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminShippingCourierController extends Controller
{
    public function index(): View
    {
        $couriers = ShippingCourier::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.shipping-couriers.index', compact('couriers'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'couriers' => ['required', 'array', 'min:1'],
            'couriers.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('shipping_couriers', 'code'),
            ],
        ], [
            'couriers.required' => 'Pilih minimal satu ekspedisi untuk ditampilkan kepada customer.',
            'couriers.min' => 'Pilih minimal satu ekspedisi untuk ditampilkan kepada customer.',
        ]);

        DB::transaction(function () use ($validated): void {
            $couriers = ShippingCourier::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->lockForUpdate()
                ->get(['code', 'name', 'is_enabled']);

            $oldEnabledCouriers = $couriers
                ->where('is_enabled', true)
                ->map(fn (ShippingCourier $courier): array => [
                    'code' => $courier->code,
                    'name' => $courier->name,
                ])
                ->values();

            $newEnabledCouriers = $couriers
                ->filter(fn (ShippingCourier $courier): bool => in_array(
                    $courier->code,
                    $validated['couriers'],
                    true
                ))
                ->map(fn (ShippingCourier $courier): array => [
                    'code' => $courier->code,
                    'name' => $courier->name,
                ])
                ->values();

            if ($oldEnabledCouriers->pluck('code')->all() === $newEnabledCouriers->pluck('code')->all()) {
                return;
            }

            // Nonaktifkan ekspedisi yang tidak dipilih.
            ShippingCourier::query()
                ->where('is_enabled', true)
                ->whereNotIn('code', $validated['couriers'])
                ->update(['is_enabled' => false]);

            // Aktifkan ekspedisi yang dipilih.
            ShippingCourier::query()
                ->where('is_enabled', false)
                ->whereIn('code', $validated['couriers'])
                ->update(['is_enabled' => true]);

            $oldNames = $oldEnabledCouriers->pluck('name')->join(', ') ?: 'tidak ada';
            $newNames = $newEnabledCouriers->pluck('name')->join(', ');

            ActivityLogger::log(
                'updated',
                'Pengaturan Ekspedisi',
                "Mengubah ekspedisi yang ditampilkan kepada customer dari {$oldNames} menjadi {$newNames}",
                null,
                [
                    'old' => [
                        'enabled_couriers' => $oldEnabledCouriers->all(),
                    ],
                    'new' => [
                        'enabled_couriers' => $newEnabledCouriers->all(),
                    ],
                ]
            );
        });

        return redirect()
            ->route('admin.shipping-couriers.index')
            ->with('success', 'Pilihan ekspedisi berhasil disimpan.');
    }
}
