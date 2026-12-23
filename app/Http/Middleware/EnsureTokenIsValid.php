<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenIsValid
{
    // Kode dari Node (middleware verifyToken) untuk akun yang dinonaktifkan/dihapus admin
    private const ACCOUNT_BLOCKED_CODES = ['ACCOUNT_DISABLED', 'ACCOUNT_NOT_FOUND'];

    public function handle(Request $request, Closure $next): Response
    {
        $accessToken = session('access_token');
        $refreshToken = session('refresh_token');
        $apiBase = env('BLATIK_SAE_API_URL');

        if (!$accessToken) {
            return $this->forceLogout($request, 'Silahkan login terlebih dahulu', 401);
        }

        // Node mengecek token DAN status akun terbaru (aktif / sudah dihapus) di setiap permintaan
        $response = Http::withToken($accessToken)->get($apiBase.'/auth/profile');

        // Akun dinonaktifkan/dihapus admin: keluarkan SEKARANG, tanpa mencoba refresh token
        if (in_array($response->json('code'), self::ACCOUNT_BLOCKED_CODES, true)) {
            return $this->forceLogout(
                $request,
                $response->json('message') ?? 'Akun Anda tidak aktif. Silakan hubungi admin.'
            );
        }

        if ($response->status() === 401 || $response->status() === 403) {

           if (!$refreshToken) {
               return $this->forceLogout($request, 'Sesi sudah habis silahkan login kembali', 401);
           }

           $refreshResponse = Http::post($apiBase.'/auth/refresh', [
                'token' => $refreshToken
           ]);

           if ($refreshResponse->successful()) {
                session(['access_token' => $refreshResponse['accessToken']]);
                return $next($request);
           }

           if (in_array($refreshResponse->json('code'), self::ACCOUNT_BLOCKED_CODES, true)) {
               return $this->forceLogout($request, $refreshResponse->json('message') ?? 'Akun Anda tidak aktif. Silakan hubungi admin.');
           }

           return $this->forceLogout($request, 'Sesi sudah habis silahkan login kembali', 401);
        }
        return $next($request);
    }

    // Hapus sesi lalu arahkan ke login. Permintaan AJAX/fetch (tambah keranjang, checkout, dll.)
    // dijawab JSON dengan logout=true; skrip di layout user yang menampilkan pesan lalu mengalihkan.
    // Tanpa ini, redirect HTML untuk fetch membuat tampilan "Terjadi kesalahan pada server".
    private function forceLogout(Request $request, string $message, int $status = 403): Response
    {
        session()->flush();

        $isAjax = $request->expectsJson()
            || $request->ajax()
            || $request->header('Sec-Fetch-Dest') === 'empty';

        if ($isAjax) {
            session()->flash('error', $message);

            return response()->json([
                'success' => false,
                'logout' => true,
                'message' => $message,
                'redirect' => route('login.page'),
            ], $status);
        }

        return redirect()->route('login.page')->with('error', $message);
    }
}