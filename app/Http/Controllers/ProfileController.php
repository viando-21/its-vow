<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function edit()
    {
        /** @var User $user */
        $user = Auth::user();
        $defaultAddress = $user->addresses()
            ->where('is_default', true)
            ->first() ?? $user->addresses()->latest()->first();

        return view('shop.profile', compact('user', 'defaultAddress'));
    }

    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:8', 'max:20'],
            'address_line' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'max:10'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',
            'phone.min' => 'Nomor HP minimal 8 digit.',
            'address_line.max' => 'Alamat maksimal 255 karakter.',
            'postal_code.regex' => 'Kode pos hanya boleh berisi angka.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
            ]);

            if (!empty($validated['address_line'])) {
                $address = $user->addresses()->where('is_default', true)->first()
                    ?? $user->addresses()->latest()->first()
                    ?? new CustomerAddress(['user_id' => $user->id]);

                $address->fill([
                    'recipient_name' => $validated['name'],
                    'phone_number' => $validated['phone'],
                    'address_line' => $validated['address_line'],
                    'province' => $validated['province'] ?? ($address->province ?: 'DI Yogyakarta'),
                    'city' => $validated['city'] ?? ($address->city ?: 'Sleman'),
                    'district' => $validated['district'] ?? $address->district,
                    'postal_code' => $validated['postal_code'] ?? ($address->postal_code ?: '55584'),
                    'is_default' => true,
                ]);
                $address->save();
            }
        });

        return redirect()->route('profile.edit')
            ->with('success', 'Profil dan alamat akun Anda berhasil diperbarui.');
    }
}
