<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryBalance;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'q.max' => 'Kata kunci pencarian rak maksimal 100 karakter.',
        ]);

        $search = trim((string) ($validated['q'] ?? ''));

        $store = Warehouse::with([
            'locations' => function ($q) use ($search) {
                $q->orderBy('code');
                if ($search !== '') {
                    $escaped = addcslashes($search, '%_\\');
                    $q->where(function ($sub) use ($escaped) {
                        $sub->where('code', 'like', "%{$escaped}%")
                            ->orWhere('name', 'like', "%{$escaped}%")
                            ->orWhere('description', 'like', "%{$escaped}%");
                    });
                }
            },
            'locations.inventoryBalances' => function ($q) {
                $q->where('physical_stock', '>', 0)->orWhere('reserved_stock', '>', 0);
            },
            'inventoryBalances',
        ])->where('is_active', true)->orderBy('id')->first();

        if (!$store) {
            $store = Warehouse::firstOrCreate(
                ['code' => 'TOKO-UTAMA'],
                [
                    'name' => 'Toko Its Vow',
                    'type' => 'store',
                    'address' => 'Bakungan, Wedomartani, Ngemplak, Sleman',
                    'phone' => '+62 888-0270-6779',
                    'is_active' => true,
                ]
            );
            if (!$store->is_active) {
                $store->update(['is_active' => true]);
            }
            $store->load([
                'locations' => function ($q) use ($search) {
                    $q->orderBy('code');
                    if ($search !== '') {
                        $escaped = addcslashes($search, '%_\\');
                        $q->where(function ($sub) use ($escaped) {
                            $sub->where('code', 'like', "%{$escaped}%")
                                ->orWhere('name', 'like', "%{$escaped}%")
                                ->orWhere('description', 'like', "%{$escaped}%");
                        });
                    }
                },
                'locations.inventoryBalances',
                'inventoryBalances',
            ]);
        }

        $warehouses = collect([$store]);
        return view('admin.warehouses.index', compact('store', 'warehouses', 'search'));
    }

    public function store(Request $request)
    {
        if (Warehouse::where('is_active', true)->exists()) {
            return back()->with('error', 'Sistem beroperasi dalam mode satu toko utama. Kelola rak penyimpanan pada toko yang sudah aktif.');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:warehouses,code'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:warehouse,store,showroom'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Warehouse::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Gudang / Toko {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:warehouses,code,' . $warehouse->id],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:warehouse,store,showroom'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $willBeActive = $request->boolean('is_active');
        if (!$willBeActive && $warehouse->is_active && Warehouse::where('is_active', true)->where('id', '!=', $warehouse->id)->doesntExist()) {
            return back()->with('error', 'Toko utama aktif tidak dapat dinonaktifkan.');
        }

        $warehouse->update([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'is_active' => $willBeActive,
        ]);

        return back()->with('success', "Data gudang {$warehouse->name} berhasil diperbarui.");
    }

    public function storeLocation(Request $request, Warehouse $warehouse)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('warehouse_locations', 'code')->where('warehouse_id', $warehouse->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'code.required' => 'Kode rak wajib diisi.',
            'code.unique' => 'Kode rak sudah digunakan pada lokasi ini.',
            'name.required' => 'Nama rak wajib diisi.',
            'name.max' => 'Nama rak maksimal 100 karakter.',
            'description.max' => 'Keterangan rak maksimal 255 karakter.',
        ]);

        WarehouseLocation::create([
            'warehouse_id' => $warehouse->id,
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', "Rak penyimpanan toko {$validated['code']} berhasil ditambahkan.");
    }

    public function updateLocation(Request $request, WarehouseLocation $location)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('warehouse_locations', 'code')
                    ->where('warehouse_id', $location->warehouse_id)
                    ->ignore($location->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'code.required' => 'Kode rak wajib diisi.',
            'code.unique' => 'Kode rak sudah digunakan pada lokasi ini.',
            'name.required' => 'Nama rak wajib diisi.',
            'name.max' => 'Nama rak maksimal 100 karakter.',
            'description.max' => 'Keterangan rak maksimal 255 karakter.',
        ]);

        $location->update([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', "Data rak {$location->code} berhasil diperbarui.");
    }

    public function destroyLocation(WarehouseLocation $location)
    {
        $deletedCode = DB::transaction(function () use ($location) {
            $lockedLocation = WarehouseLocation::where('id', $location->id)->lockForUpdate()->first();
            if (!$lockedLocation) {
                return null;
            }

            $hasStock = InventoryBalance::where('warehouse_location_id', $lockedLocation->id)
                ->where(fn ($q) => $q->where('physical_stock', '>', 0)->orWhere('reserved_stock', '>', 0))
                ->lockForUpdate()
                ->exists();

            if ($hasStock) {
                return false;
            }

            $code = $lockedLocation->code;
            $lockedLocation->delete();
            return $code;
        });

        if ($deletedCode === false) {
            return back()->with('error', "Rak {$location->code} ({$location->name}) tidak dapat dihapus karena masih memiliki stok.");
        }

        if ($deletedCode === null) {
            return back()->with('error', 'Rak tidak ditemukan.');
        }

        return back()->with('success', "Rak {$deletedCode} berhasil dihapus.");
    }
}
