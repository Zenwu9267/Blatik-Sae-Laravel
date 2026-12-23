<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;
use Illuminate\Support\Facades\Session;

class ProfileController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function index()
    {
        $user = Session::get('user');
        if (!$user) {
            return redirect()->route('login.page')->with('error', 'Silakan login terlebih dahulu.');
        }

        return view('components.user-profile', [
            'title' => 'Profil Saya'
        ]);
    }

    public function update(Request $request)
    {
        $user = Session::get('user');
        if (!$user) {
            return redirect()->route('login.page')->with('error', 'Silakan login terlebih dahulu.');
        }

        $request->validate(
            [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|regex:/^[0-9]+$/|max:20',
                'address' => 'nullable|string|max:500',
                'current_password' => 'required_with:password',
                // Aturan sama dengan register (min 8). Sebelumnya min 6, akibatnya password
                // 6-7 karakter lolos di sini tapi ditolak form login.
                'password' => 'nullable|min:8|confirmed|different:current_password',
            ],
            [
                'name.required' => 'Nama wajib diisi.',
                'name.max' => 'Nama maksimal 255 karakter.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
                'phone.max' => 'Nomor telepon maksimal 20 digit.',
                'address.max' => 'Alamat maksimal 500 karakter.',
                'current_password.required_with' => 'Password saat ini wajib diisi untuk mengganti password.',
                'password.min' => 'Password baru minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok dengan password baru.',
                'password.different' => 'Password baru tidak boleh sama dengan password saat ini.',
            ]
        );

        $userId = $user['id'];

        $updateData = [
            'name' => trim($request->input('name')),
            'email' => trim($request->input('email')),
            'phone' => $request->input('phone') ?? '',
            'address' => $request->input('address') ?? '',
        ];

        // 1. Simpan data profil. Kalau ditolak (mis. email sudah dipakai pelanggan lain),
        //    tampilkan alasannya apa adanya dan jangan lanjut ke ganti password.
        $profileResult = $this->api->updateUserWithStatus($userId, $updateData);

        if (!$profileResult['success']) {
            $redirect = redirect()->back()
                ->withInput($request->except(['current_password', 'password', 'password_confirmation']));

            if (str_contains(strtolower($profileResult['message']), 'email')) {
                return $redirect->withErrors(['email' => $profileResult['message']]);
            }

            return $redirect->with('error', $profileResult['message']);
        }

        // Sinkronkan session dengan data terbaru
        $user['name'] = $updateData['name'];
        $user['email'] = $updateData['email'];
        $user['phone'] = $updateData['phone'];
        $user['address'] = $updateData['address'];
        Session::put('user', $user);
        Session::put('user_name', $updateData['name']);
        Session::put('user_email', $updateData['email']);

        // 2. Ganti password (hanya kalau kolom password baru diisi)
        if ($request->filled('password')) {
            $passwordResult = $this->api->changePasswordWithStatus(
                $userId,
                $request->input('current_password'),
                $request->input('password')
            );

            if (!$passwordResult['success']) {
                \Log::warning('Password change failed', ['user_id' => $userId, 'message' => $passwordResult['message']]);

                $redirect = redirect()->back()
                    ->withInput($request->except(['current_password', 'password', 'password_confirmation']))
                    ->with('error', 'Profil berhasil disimpan, tetapi password belum diubah. ' . $passwordResult['message'] . '.');

                if (str_contains(strtolower($passwordResult['message']), 'saat ini salah')) {
                    $redirect->withErrors(['current_password' => 'Password saat ini salah.']);
                }

                return $redirect;
            }

            return redirect()->back()->with('success', 'Profil dan password berhasil diperbarui!');
        }

        return redirect()->back()->with('success', 'Profil berhasil diperbarui!');
    }
}