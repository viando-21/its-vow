<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    protected function mergeGuestCart(string $guestSessionId, User $user): void
    {
        $guestCart = Cart::with('items.productVariant.product')->where('session_id', $guestSessionId)->first();
        if (!$guestCart || $guestCart->items->isEmpty()) {
            return;
        }

        $userCart = Cart::firstOrCreate(['user_id' => $user->id]);
        foreach ($guestCart->items as $guestItem) {
            $existing = CartItem::where('cart_id', $userCart->id)
                ->where('product_variant_id', $guestItem->product_variant_id)
                ->first();

            $variant = $guestItem->productVariant;
            $isAvailable = $variant
                && $variant->is_active
                && $variant->product
                && !$variant->product->trashed()
                && $variant->product->is_active
                && $variant->available_stock >= 1;

            if (!$isAvailable) {
                if ($existing) {
                    $existing->delete();
                }
                continue;
            }

            $baseQty = $existing ? max(0, (int) $existing->quantity) : 0;
            $mergedQty = min($variant->available_stock, $baseQty + max(0, (int) $guestItem->quantity));

            if ($mergedQty < 1) {
                if ($existing) {
                    $existing->delete();
                }
                continue;
            }

            if ($existing) {
                $existing->quantity = $mergedQty;
                $existing->save();
            } else {
                CartItem::create([
                    'cart_id' => $userCart->id,
                    'product_variant_id' => $guestItem->product_variant_id,
                    'quantity' => $mergedQty,
                ]);
            }
        }
        $guestCart->delete();
    }
    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('home');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
        ]);

        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login yang gagal. Silakan coba kembali dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $oldSessionId = $request->session()->getId();
        $remember = $request->boolean('remember');

        $existingUser = User::where('email', $credentials['email'])->first();
        if ($existingUser && empty($existingUser->password) && !empty($existingUser->google_id)) {
            return back()->withErrors([
                'email' => 'Akun ini terdaftar menggunakan Google. Silakan masuk dengan Google atau gunakan fitur Lupa Password.',
            ])->onlyInput('email');
        }

        try {
            $authenticated = Auth::attempt($credentials, $remember);
        } catch (\RuntimeException $e) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withErrors([
                'email' => 'Format hash password pada akun ini tidak valid. Silakan reset password melalui fitur Lupa Password atau hubungi admin.',
            ])->onlyInput('email');
        }

        if ($authenticated) {
            RateLimiter::clear($throttleKey);
            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin.',
                ]);
            }

            $this->mergeGuestCart($oldSessionId, $user);
            $request->session()->regenerate();

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', "Selamat datang kembali, {$user->name}!");
            }

            return redirect()->intended(route('home'))
                ->with('success', "Selamat datang kembali, {$user->name}!");
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function showRegisterForm()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'min:8', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',
            'phone.min' => 'Nomor HP minimal terdiri dari 8 digit.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $oldSessionId = $request->session()->getId();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'role' => 'customer',
            'is_active' => true,
            'password' => Hash::make($validated['password']),
        ]);

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Gagal mengirim email verifikasi ke {$user->email}: " . $e->getMessage());
        }

        Auth::login($user);
        $this->mergeGuestCart($oldSessionId, $user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('success', "Selamat datang di It's Vow, {$user->name}! Silakan periksa email Anda untuk memverifikasi akun.");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('info', 'Anda telah berhasil keluar (logout).');
    }
}
