<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;

class PaymentController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    // Tombol "Cek Status" pelanggan.
    //
    // Urutan kerja:
    // 1. Baca status TERBARU pesanan dari database (lewat Node). Kalau sudah 'paid' atau
    //    'cancelled' (mis. admin baru saja menandai lunas), langsung tampilkan tanpa
    //    bertanya ke Midtrans: itu sebabnya perubahan admin langsung terlihat tanpa refresh.
    // 2. Kalau masih pending (atau failed), minta Node bertanya ke Midtrans lalu memperbarui status.
    public function checkStatus(Request $request)
    {
        $orderCode = $request->input('order_id');

        if (!$orderCode) {
            return response()->json(['success' => false, 'message' => 'ID pesanan wajib diisi'], 400);
        }

        // 1. Status terbaru di database
        $details = $this->api->getOrderDetails($orderCode);
        $order = $details['data'] ?? null;

        if (!$order) {
            // not_found: pesanan sudah tidak ada (mis. dihapus admin) -> halaman user memuat ulang daftarnya
            return response()->json([
                'success' => false,
                'not_found' => true,
                'message' => $details['message'] ?? 'Pesanan tidak ditemukan',
            ], 404);
        }

        $dbStatus = $order['payment_status'] ?? 'pending';

        if (in_array($dbStatus, ['paid', 'cancelled'])) {
            $method = $order['payment_method'] ?? null;

            return $this->respond($dbStatus, $order['id'] ?? null, null, [
                // 'midtrans' = nilai awal (belum memilih metode), jadi tidak ditampilkan sebagai metode
                'payment_method' => ($method && strtolower($method) !== 'midtrans') ? $method : null,
            ]);
        }

        // 2. Masih pending/failed: Node bertanya ke Midtrans dan memperbarui status
        $result = $this->api->syncPaymentStatus($orderCode);

        if (!$result['success']) {
            \Log::warning('Payment status sync failed', ['order_code' => $orderCode, 'result' => $result]);

            $code = in_array($result['status_code'], [404, 502, 503]) ? $result['status_code'] : 500;

            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Gagal memeriksa status pembayaran',
            ], $code);
        }

        return $this->respond(
            $result['data']['payment_status'] ?? $dbStatus,
            $result['data']['order_id'] ?? ($order['id'] ?? null),
            $result['data']['transaction_status'] ?? null,
            [
                'payment_method' => $result['data']['payment_method'] ?? null,
                'payment_url' => $result['data']['payment_url'] ?? null,
                'payment_expires_at' => $result['data']['payment_expires_at'] ?? null,
                'failure_reason' => $result['data']['failure_reason'] ?? null,
            ]
        );
    }

    private function respond($paymentStatus, $orderId, $transactionStatus, array $extra = [])
    {
        // Pesanan lunas: pastikan keranjang kosong (biasanya sudah, ini cuma jaga-jaga)
        if ($paymentStatus === 'paid') {
            $user = session('user');
            if ($user && isset($user['id'])) {
                $this->api->clearCart($user['id']);
            }
        }

        return response()->json(array_merge([
            'success' => true,
            'payment_status' => $paymentStatus,
            'transaction_status' => $transactionStatus,
            'order_id' => $orderId,
        ], $extra));
    }
}