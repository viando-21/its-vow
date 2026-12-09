<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to the Google OAuth authentication page.
     */
    public function redirectToGoogle()
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        if (empty($clientId) || empty($clientSecret)) {
            return redirect()->route('login')->with('error', 
                'Fitur Login Google belum dikonfigurasi pada server ini. Silakan atur GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env terlebih dahulu.'
            );
        }

        try {
            return Socialite::driver('google')
                ->scopes(['openid', 'profile', 'email'])
                ->redirect();
        } catch (\Exception $e) {
            Log::error('Google OAuth Redirect Error: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Gagal menghubungi server autentikasi Google. Silakan coba beberapa saat lagi.');
        }
    }

    /**
     * Obtain the user information from Google.
     */
    public function handleGoogleCallback(Request $request)
    {
        // Handle cancel or denied authorization from user
        if ($request->has('error') || $request->input('error') === 'access_denied') {
            return redirect()->route('login')->with('info', 'Proses masuk dengan Google telah dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            Log::error('Google OAuth Callback Error: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Autentikasi Google gagal atau kedaluwarsa. Silakan coba lagi.');
        }

        if (!$googleUser || empty($googleUser->getEmail())) {
            return redirect()->route('login')->with('error', 'Tidak dapat mengambil informasi email dari akun Google Anda.');
        }

        $rawUser = (array) ($googleUser->user ?? []);
        $isEmailVerified = ($rawUser['email_verified'] ?? $rawUser['verified_email'] ?? false) === true;
        if (!$isEmailVerified) {
            return redirect()->route('login')->with('error', 'Email pada akun Google Anda belum terverifikasi oleh Google.');
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();
        $name = $googleUser->getName() ?? explode('@', $email)[0];
        $avatar = $googleUser->getAvatar();

        // 1. Check if user already exists by google_id
        $user = User::where('google_id', $googleId)->first();

        if (!$user) {
            // 2. Check if user exists by email
            $user = User::where('email', $email)->first();

            if ($user) {
                if (!$user->is_active) {
                    return redirect()->route('login')->withErrors([
                        'email' => 'Akun Anda dinonaktifkan oleh administrator. Silakan hubungi customer service.',
                    ]);
                }

                // Never auto-link privileged admin accounts or unverified local accounts via OAuth email matching
                if ($user->role === 'admin') {
                    return redirect()->route('login')->with('error', 'Akun administrator tidak dapat ditautkan otomatis melalui Google. Silakan masuk menggunakan email dan kata sandi.');
                }

                if (is_null($user->email_verified_at)) {
                    return redirect()->route('login')->with('error', 'Email ini sudah terdaftar tetapi belum diverifikasi. Silakan login menggunakan kata sandi dan verifikasi email Anda terlebih dahulu.');
                }

                // Link Google account to verified, active customer account
                $user->google_id = $googleId;
                if (empty($user->avatar)) {
                    $user->avatar = $avatar;
                }
                $user->save();
            } else {
                // 3. Create new customer user
                // Security: NEVER assign admin role through Google registration
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => null, // Password is null for OAuth-only accounts
                    'google_id' => $googleId,
                    'avatar' => $avatar,
                    'role' => 'customer',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
            }
        } else {
            // Account status check before mutating profile attributes
            if (!$user->is_active) {
                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Anda dinonaktifkan oleh administrator. Silakan hubungi customer service.',
                ]);
            }

            // Update avatar if provided
            if (!empty($avatar) && $user->avatar !== $avatar) {
                $user->avatar = $avatar;
                $user->save();
            }
        }

        // Account status check
        if (!$user->is_active) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda dinonaktifkan oleh administrator. Silakan hubungi customer service.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'))
                ->with('success', "Selamat datang kembali, {$user->name}!");
        }

        return redirect()->intended(route('home'))
            ->with('success', "Berhasil masuk dengan akun Google ({$user->email})!");
    }
}
