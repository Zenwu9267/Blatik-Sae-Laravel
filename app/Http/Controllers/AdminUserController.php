<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;

class AdminUserController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    public function index()
    {
        $response = $this->api->getAllUsers();
        
        $users = [];
        if (isset($response['data'])) {
            $users = $response['data'];
        }

        return view('components.admin-user', [
            'users' => $users
        ]);
    }

    // Nonaktifkan / aktifkan akun pelanggan (soft delete: pesanan & pendapatan tetap aman)
    public function toggleStatus(Request $request)
    {
        $request->validate([
            'userId' => 'required',
            'isActive' => 'required|in:0,1',
        ]);

        $result = $this->api->setUserActive($request->input('userId'), (int) $request->input('isActive') === 1);

        return redirect()->route('admin.user')->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }

    public function edit($id)
    {
        $response = $this->api->getUserById($id);
        
        if (!isset($response['data'])) {
            return redirect()->route('admin.user')->with('error', 'Pengguna tidak ditemukan');
        }

        return view('components.admin-user-edit', [
            'user' => $response['data']
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|regex:/^[0-9]+$/',
            'address' => 'nullable|string',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
        ]);

        $data = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'address' => $request->input('address'),
        ];

        $result = $this->api->updateUserWithStatus($id, $data);

        if ($result['success']) {
            return redirect()->route('admin.user')->with('success', 'Pengguna berhasil diperbarui');
        }

        // Pesan dari Node (mis. "Email sudah digunakan oleh pelanggan lain") ditampilkan apa adanya
        return redirect()->back()->withInput()->withErrors(['email' => $result['message']]);
    }

    public function destroy(Request $request)
    {
        $userId = $request->input('userId');
        
        try {
            $response = $this->api->deleteUser($userId);
        } catch (\Exception $e) {
            // Pesan dari Node (mis. "Pengguna ini memiliki 3 pesanan...") ditampilkan apa adanya
            return redirect()->route('admin.user')->with('error', $e->getMessage());
        }

        if (isset($response['message'])) {
            return redirect()->route('admin.user')->with('success', 'Pengguna berhasil dihapus');
        }

        return redirect()->route('admin.user')->with('error', 'Gagal menghapus pengguna');
    }
}