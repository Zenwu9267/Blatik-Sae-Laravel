<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BlatikSaeApi;

class UserOrderController extends Controller
{
    protected $api;

    public function __construct(BlatikSaeApi $api)
    {
        $this->api = $api;
    }

    // Pelanggan membatalkan pesanan miliknya yang masih 'pending'.
    // Kepemilikan pesanan & status diverifikasi di Node (lewat JWT), bukan di sini.
    public function cancel(Request $request)
    {
        $request->validate([
            'orderId' => 'required'
        ]);

        $result = $this->api->cancelOrder($request->input('orderId'));

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}