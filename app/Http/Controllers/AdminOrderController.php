<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;

class AdminOrderController extends Controller
{
    protected $api;

    public function __construct()
    {
        $this->api = new BlatikSaeApi();
    }

    public function index()
    {
        $response = $this->api->getAllOrders();

        $orders = $response['data'] ?? [];

        return view('components.admin-order', compact('orders'));
    }

    // Daftar pesanan terbaru dalam bentuk JSON. Dipakai halaman admin untuk memantau perubahan
    // (pesanan baru / status berubah) tiap beberapa detik tanpa memuat ulang halaman.
    public function data()
    {
        try {
            $response = $this->api->getAllOrders();

            if (!isset($response['data'])) {
                return response()->json(['message' => 'Gagal memuat pesanan'], 502);
            }

            return response()->json(['orders' => $response['data']]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal memuat pesanan'], 502);
        }
    }

    public function show($orderCode)
    {
        try {
            $response = $this->api->getOrderDetails($orderCode);

            if (isset($response['data'])) {
                return response()->json($response['data']);
            }

            return response()->json(['message' => 'Order not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch order details: ' . $e->getMessage()], 500);
        }
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'orderId' => 'required',
            'paymentStatus' => 'required|in:pending,paid,failed'
        ]);

        $response = $this->api->updateOrderStatus(
            $request->orderId,
            $request->paymentStatus
        );

        if (isset($response['message'])) {
            return redirect()->route('admin.order')->with('success', $response['message']);
        }

        return redirect()->route('admin.order')->with('error', 'Failed to update order status');
    }

    public function updateShippingStatus(Request $request)
    {
        $request->validate([
            'orderId' => 'required',
            'shippingStatus' => 'required|in:Menunggu,Diproses,Dikirim,Selesai'
        ]);

        $response = $this->api->updateShippingStatus(
            $request->orderId,
            $request->shippingStatus
        );

        if (isset($response['message'])) {
            return redirect()->route('admin.order')
                ->with('success', $response['message']);
        }

        return redirect()->route('admin.order')
            ->with('error', 'Failed to update shipping status');
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'orderId' => 'required'
        ]);

        try {
            $response = $this->api->deleteOrder($request->orderId);
        } catch (\Exception $e) {
            return redirect()->route('admin.order')->with('error', $e->getMessage());
        }

        if (isset($response['message'])) {
            return redirect()->route('admin.order')->with('success', $response['message']);
        }

        return redirect()->route('admin.order')->with('error', 'Gagal menghapus pesanan');
    }
}