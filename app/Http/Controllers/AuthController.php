<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Services\BlatikSaeApi;

class AuthController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function register(Request $request)
    {
        $validated = $request->validate(
            [
                'name' => 'required|string',
                'email' => 'required|email',
                'password' => 'required|min:8|confirmed',
                'phone' => 'nullable|string|regex:/^[0-9]+$/',
                'address' => 'nullable|string'
            ],
            [
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok dengan password.',
                'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            ]
        );

        try {
            $response = $this->api->register(
                $validated['name'],
                $validated['email'],
                $validated['password'],
                $validated['phone'] ?? null,
                $validated['address'] ?? null
            );

            if (isset($response['message']) && str_contains(strtolower($response['message']), 'berhasil')) {
                return redirect()->route('login.page')->with('success', 'Anda berhasil register silahkan login');
            }

            return back()->withInput()->with('error', $response['message'] ?? 'Registrasi gagal silahkan coba lagi');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function login(Request $request)
    {
        $validated = $request->validate(
            [
                'email' => 'required|email',
                // Login hanya cek "diisi". Aturan panjang password berlaku saat
                // register / ganti password, bukan di sini: kalau tidak, akun yang
                // passwordnya <8 karakter (mis. dari form profil lama) tidak bisa login.
                'password' => 'required'
            ],
            [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.'
            ]
        );

        // Batasi percobaan login: maksimal 5 kali GAGAL per 15 menit untuk kombinasi email + IP.
        // Kalau cache bermasalah, pembatas dilewati (fail-open) supaya login tidak ikut mati.
        $throttleKey = 'login:' . Str::lower($validated['email']) . '|' . $request->ip();
        $maxAttempts = 5;
        $decaySeconds = 5 * 60;

        try {
            if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
                $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

                return back()->with('error', "Terlalu banyak percobaan login. Coba lagi dalam {$minutes} menit.");
            }
        } catch (\Throwable $e) {
            \Log::warning('Login rate limiter unavailable: ' . $e->getMessage());
        }

        try {

            $response = $this->api->login(
                $validated['email'],
                $validated['password']
            );

            if (isset($response['accessToken'])) {

                try { RateLimiter::clear($throttleKey); } catch (\Throwable $e) {}

                // Ambil data user lengkap
                $userId = $response['user']['id'];
                $userDetailsResponse = $this->api->getUserById($userId);

                $userData = $response['user'];

                if (isset($userDetailsResponse['data'])) {
                    $userData = $userDetailsResponse['data'];
                }

                session([
                    'access_token' => $response['accessToken']['token'],
                    'refresh_token' => $response['accessToken']['refreshToken'],
                    'user' => $userData,
                    'user_role' => $userData['role'],
                    'user_name' => $userData['name'],
                    'user_email' => $userData['email']
                ]);

                if ($userData['role'] === 'admin') {
                    return redirect()->route('admin.dashboard');
                }

                return redirect()->route('user.home');
            }

            return back()->with('error', 'Login gagal.');
        } catch (\Exception $e) {

            // Hanya login yang benar-benar salah (email/password) yang dihitung sebagai percobaan,
            // bukan error server atau akun nonaktif.
            if (str_contains(Str::lower($e->getMessage()), 'salah')) {
                try { RateLimiter::hit($throttleKey, $decaySeconds); } catch (\Throwable $t) {}
            }

            return back()
                ->with('error', $e->getMessage());
        }
    }


    public function logout()
    {
        session()->flush();
        return redirect()->route('login.page');
    }
}