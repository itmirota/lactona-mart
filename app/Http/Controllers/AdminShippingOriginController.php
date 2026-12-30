<?php

namespace App\Http\Controllers;

use App\Models\ShippingOrigin;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminShippingOriginController extends Controller
{
    public function index(Request $request): View
    {
        // Validasi pencarian dan filter
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:all,active,inactive,default'],
        ]);

        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? 'all';

        // Statistik seluruh lokasi pengiriman
        $totalOrigins = ShippingOrigin::query()->count();

        $activeOrigins = ShippingOrigin::query()
            ->where('is_active', true)
            ->count();

        $inactiveOrigins = $totalOrigins - $activeOrigins;

        // Mendapatkan lokasi utama
        $defaultOrigin = ShippingOrigin::query()
            ->where('is_default', true)
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        // Daftar lokasi pengiriman
        $origins = ShippingOrigin::query()

            // Pencarian berdasarkan nama, alamat, dan wilayah
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('rajaongkir_destination', 'like', "%{$search}%");
                });
            })

            // Filter status aktif
            ->when($status === 'active', function ($query) {
                $query->where('is_active', true);
            })

            // Filter status nonaktif
            ->when($status === 'inactive', function ($query) {
                $query->where('is_active', false);
            })

            // Filter lokasi utama
            ->when($status === 'default', function ($query) {
                $query->where('is_default', true);
            })

            // Pengurutan dan pagination
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        // Mengirim seluruh variabel ke Blade
        return view('admin.shipping-origins.index', compact(
            'origins',
            'totalOrigins',
            'activeOrigins',
            'inactiveOrigins',
            'defaultOrigin',
            'search',
            'status'
        ));
    }

    public function create(): View
    {
        return view('admin.shipping-origins.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($validated): void {
            $origin = ShippingOrigin::create([
                ...$validated,
                'rajaongkir_query' => null,
                'is_default' => false,
            ]);

            if ($validated['is_default']) {
                $this->setAsDefault($origin);
            } else {
                $this->ensureActiveDefault();
            }

            $origin->refresh();

            ActivityLogger::log(
                'created',
                'Lokasi Pengiriman',
                "Menambahkan lokasi pengiriman {$origin->name}",
                $origin,
                ['new' => $this->originSnapshot($origin)]
            );
        });

        return redirect()
            ->route('admin.shipping-origins.index')
            ->with('success', 'Lokasi pengiriman berhasil ditambahkan.');
    }

    public function edit(ShippingOrigin $shippingOrigin): View
    {
        return view('admin.shipping-origins.edit', ['origin' => $shippingOrigin]);
    }

    public function update(Request $request, ShippingOrigin $shippingOrigin): RedirectResponse
    {
        $validated = $this->validatedData($request);

        DB::transaction(function () use ($validated, $shippingOrigin): void {
            $origin = ShippingOrigin::query()
                ->lockForUpdate()
                ->findOrFail($shippingOrigin->id);
            $oldSnapshot = $this->originSnapshot($origin);

            if ($origin->is_active && ! $validated['is_active']) {
                $hasAnotherActiveOrigin = ShippingOrigin::query()
                    ->where('is_active', true)
                    ->where('id', '!=', $origin->id)
                    ->exists();

                if (! $hasAnotherActiveOrigin) {
                    throw ValidationException::withMessages([
                        'is_active' => 'Minimal harus ada satu lokasi pengiriman yang aktif.',
                    ]);
                }
            }

            $origin->fill([
                ...$validated,
                'rajaongkir_query' => null,
                'is_default' => false,
            ]);
            $origin->save();

            if ($validated['is_default']) {
                $this->setAsDefault($origin);
            } else {
                $this->ensureActiveDefault();
            }

            $origin->refresh();
            $newSnapshot = $this->originSnapshot($origin);

            if ($oldSnapshot !== $newSnapshot) {
                ActivityLogger::log(
                    'updated',
                    'Lokasi Pengiriman',
                    "Memperbarui lokasi pengiriman {$origin->name}",
                    $origin,
                    [
                        'old' => $oldSnapshot,
                        'new' => $newSnapshot,
                    ]
                );
            }
        });

        return redirect()
            ->route('admin.shipping-origins.index')
            ->with('success', 'Lokasi pengiriman berhasil diperbarui.');
    }

    public function destroy(ShippingOrigin $shippingOrigin): RedirectResponse
    {
        DB::transaction(function () use ($shippingOrigin): void {
            $origin = ShippingOrigin::query()
                ->lockForUpdate()
                ->findOrFail($shippingOrigin->id);

            if ($origin->is_active) {
                $hasAnotherActiveOrigin = ShippingOrigin::query()
                    ->where('is_active', true)
                    ->where('id', '!=', $origin->id)
                    ->exists();

                if (! $hasAnotherActiveOrigin) {
                    throw ValidationException::withMessages([
                        'origin' => 'Lokasi aktif terakhir tidak dapat dihapus. Tambahkan atau aktifkan lokasi lain terlebih dahulu.',
                    ]);
                }
            }

            $oldSnapshot = $this->originSnapshot($origin);
            $origin->delete();
            $this->ensureActiveDefault();

            ActivityLogger::log(
                'deleted',
                'Lokasi Pengiriman',
                "Menghapus lokasi pengiriman {$oldSnapshot['name']}",
                $origin,
                ['old' => $oldSnapshot]
            );
        });

        return redirect()
            ->route('admin.shipping-origins.index')
            ->with('success', 'Lokasi pengiriman berhasil dihapus.');
    }

    /**
     * @return array{
     *     name: string,
     *     address: string,
     *     rajaongkir_destination_id: int,
     *     rajaongkir_destination: string,
     *     is_active: bool,
     *     is_default: bool,
     *     sort_order: int
     * }
     */
    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:2000'],
            'destination_id' => ['required', 'integer', 'min:1'],
            'destination_label' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], [
            'destination_id.required' => 'Pilih wilayah asal dari hasil pencarian RajaOngkir.',
            'destination_label.required' => 'Pilih wilayah asal dari hasil pencarian RajaOngkir.',
        ]);

        $isActive = (bool) $validated['is_active'];
        $isDefault = (bool) $validated['is_default'];

        if ($isDefault && ! $isActive) {
            throw ValidationException::withMessages([
                'is_default' => 'Lokasi utama harus dalam keadaan aktif.',
            ]);
        }

        return [
            'name' => $validated['name'],
            'address' => $validated['address'],
            'rajaongkir_destination_id' => (int) $validated['destination_id'],
            'rajaongkir_destination' => $validated['destination_label'],
            'is_active' => $isActive,
            'is_default' => $isDefault,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    private function setAsDefault(ShippingOrigin $origin): void
    {
        ShippingOrigin::query()
            ->where('id', '!=', $origin->id)
            ->update(['is_default' => false]);

        $origin->update(['is_default' => true]);
    }

    private function ensureActiveDefault(): void
    {
        $hasActiveDefault = ShippingOrigin::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->exists();

        if ($hasActiveDefault) {
            return;
        }

        $nextDefault = ShippingOrigin::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if ($nextDefault) {
            $this->setAsDefault($nextDefault);
        }
    }

    /**
     * @return array<string, bool|int|string|null>
     */
    private function originSnapshot(ShippingOrigin $origin): array
    {
        return [
            'name' => $origin->name,
            'address' => $origin->address,
            'destination_id' => $origin->rajaongkir_destination_id,
            'destination' => $origin->rajaongkir_destination,
            'is_active' => (bool) $origin->is_active,
            'is_default' => (bool) $origin->is_default,
            'sort_order' => (int) $origin->sort_order,
        ];
    }
}
