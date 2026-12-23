<?php

namespace App\Http\Controllers;

class SessionController extends Controller
{
    // Dipanggil berkala oleh layout user. Cukup melewati middleware auth.token:
    // kalau akun sudah dinonaktifkan/dihapus admin, middleware yang mengeluarkan pengguna.
    public function check()
    {
        return response()->json(['ok' => true]);
    }
}