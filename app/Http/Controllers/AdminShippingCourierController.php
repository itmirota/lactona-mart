<?php

namespace App\Http\Controllers;

use App\Models\ShippingCourier;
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
            ShippingCourier::query()->update(['is_enabled' => false]);
            ShippingCourier::query()
                ->whereIn('code', $validated['couriers'])
                ->update(['is_enabled' => true]);
        });

        return redirect()
            ->route('admin.shipping-couriers.index')
            ->with('success', 'Pilihan ekspedisi berhasil disimpan.');
    }
}
