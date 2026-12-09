<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicationSetting;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'store_name' => ApplicationSetting::get('store_name', 'Its Vow'),
            'store_phone' => ApplicationSetting::get('store_phone', '+62 888-0270-6779'),
            'store_email' => ApplicationSetting::get('store_email', 'hello@itsvow.com'),
            'store_address' => ApplicationSetting::get('store_address', 'Bakungan, Wedomartani, Ngemplak, Sleman, DI Yogyakarta'),
            'shipping_flat_reguler' => ApplicationSetting::get('shipping_flat_reguler', '20000'),
            'shipping_flat_express' => ApplicationSetting::get('shipping_flat_express', '35000'),
            'midtrans_server_key_masked' => substr((string) config('services.midtrans.server_key', ''), 0, 8) . '************************',
            'midtrans_client_key' => (string) config('services.midtrans.client_key', ''),
            'midtrans_is_production' => config('services.midtrans.is_production', false) ? 'Production' : 'Sandbox (Testing)',
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_phone' => ['required', 'string', 'max:50'],
            'store_email' => ['required', 'email', 'max:255'],
            'store_address' => ['required', 'string'],
            'shipping_flat_reguler' => ['required', 'numeric', 'min:0'],
            'shipping_flat_express' => ['required', 'numeric', 'min:0'],
        ]);

        foreach ($validated as $key => $value) {
            ApplicationSetting::set($key, (string) $value, 'general');
        }

        $primaryStore = Warehouse::where('is_active', true)->orderBy('id')->first();
        if ($primaryStore) {
            $primaryStore->update([
                'name' => $validated['store_name'],
                'phone' => $validated['store_phone'],
                'address' => $validated['store_address'],
            ]);
        }

        return back()->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
